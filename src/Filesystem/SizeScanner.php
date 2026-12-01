<?php
/**
 * Iterative directory size scanner as a resumable Job.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core\Filesystem;

use Cokama\Core\Jobs\Job;
use Cokama\Core\Strings;

/**
 * Walks a filesystem tree without recursion or symlink following.
 *
 * State keeps directory aggregates only (never one node per file) plus capped
 * top-file and dead-weight file lists so option/AJAX payloads stay small.
 */
final class SizeScanner implements Job {

	/**
	 * Include children for directories at or above this size (bytes).
	 *
	 * @var int
	 */
	const CHILD_THRESHOLD = 1048576; // 1 MB.

	/**
	 * Max paths kept in the top-files list.
	 *
	 * @var int
	 */
	const TOP_FILES_CAP = 50;

	/**
	 * Max dead-weight file matches kept in state.
	 *
	 * @var int
	 */
	const DEAD_FILES_CAP = 500;

	/**
	 * Max unreadable paths listed (extras counted only).
	 *
	 * @var int
	 */
	const UNREADABLE_CAP = 100;

	/**
	 * @return string
	 */
	public function id() {
		return 'size_scanner';
	}

	/**
	 * @param array<string,mixed> $params Start params; `root` optional.
	 * @return array<string,mixed>
	 */
	public function start( array $params ) {
		$requested = isset( $params['root'] ) ? (string) $params['root'] : '';
		$extra     = array();
		$scan_all  = ( '' === trim( $requested ) );
		if ( '' !== trim( $requested ) ) {
			$root  = self::resolve_allowed_root( $requested );
			$stack = array( $root );
		} else {
			$stack = self::outermost_allowed_roots();
			if ( empty( $stack ) ) {
				$root  = self::resolve_allowed_root( '' );
				$stack = array( $root );
			} else {
				$root = $stack[0];
				if ( defined( 'ABSPATH' ) ) {
					$abs = realpath( (string) ABSPATH );
					if ( false !== $abs ) {
						$abs_n = self::norm( rtrim( $abs, '/\\' ) );
						foreach ( $stack as $candidate ) {
							if ( $candidate === $abs_n ) {
								$root = $candidate;
								break;
							}
						}
					}
				}
				foreach ( $stack as $candidate ) {
					if ( $candidate !== $root ) {
						$extra[] = $candidate;
					}
				}
			}
		}
		return array(
			'root'                      => $root,
			'stack'                     => array_values( $stack ),
			'extra_roots'               => $extra,
			'scan_all_roots'            => $scan_all,
			'done'                      => false,
			'progress'                  => 0,
			'message'                   => Strings::get( 'scan_starting' ),
			'total_bytes'               => 0,
			'total_files'               => 0,
			'unreadable'                => array(),
			'unreadable_count'          => 0,
			'nodes'                     => array(),
			'top_files'                 => array(),
			'dead_files'                => array(),
			'dead_files_overflow'       => 0,
			'dead_files_overflow_bytes' => 0,
			'visited'                   => 0,
			'estimated'                 => max( 1, count( $stack ) ),
		);
	}

	/**
	 * Resolve a scan root that must lie under ABSPATH (or WP_CONTENT_DIR).
	 *
	 * Outside WordPress (unit tests / CLI without ABSPATH), any real directory
	 * is accepted so fixtures can be scanned; WordPress loads always enforce
	 * the allow-list.
	 *
	 * @param string $requested Requested path.
	 * @return string Absolute allowed root.
	 */
	public static function resolve_allowed_root( $requested ) {
		$fallback  = defined( 'ABSPATH' ) ? rtrim( (string) ABSPATH, '/\\' ) : getcwd();
		$candidate = '' !== trim( (string) $requested ) ? (string) $requested : $fallback;
		$real      = realpath( $candidate );
		if ( false === $real || ! is_dir( $real ) ) {
			$fb = realpath( $fallback );
			return false !== $fb ? self::norm( $fb ) : self::norm( $fallback );
		}
		$real = self::norm( $real );

		if ( ! defined( 'ABSPATH' ) ) {
			return $real;
		}

		if ( self::path_is_under_roots( $real, self::allowed_roots() ) ) {
			return $real;
		}

		$fb = realpath( $fallback );
		return false !== $fb ? self::norm( $fb ) : self::norm( $fallback );
	}

	/**
	 * Whether $path is equal to or under one of the allowed roots.
	 *
	 * @param string            $path  Absolute normalised path.
	 * @param array<int,string> $roots Allowed roots.
	 * @return bool
	 */
	public static function path_is_under_roots( $path, array $roots ) {
		$path_real = realpath( (string) $path );
		$path_n    = self::norm( rtrim( false !== $path_real ? $path_real : (string) $path, '/\\' ) );
		foreach ( $roots as $base ) {
			$base_real = realpath( (string) $base );
			if ( false === $base_real ) {
				continue;
			}
			$base_n = self::norm( rtrim( $base_real, '/\\' ) );
			if ( $path_n === $base_n || 0 === strpos( $path_n . '/', $base_n . '/' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Allowed scan roots. Filterable via `cokama_tools_scan_roots`.
	 *
	 * @return array<int,string>
	 */
	public static function allowed_roots() {
		$roots = array();
		if ( defined( 'ABSPATH' ) ) {
			$roots[] = (string) ABSPATH;
		}
		if ( defined( 'WP_CONTENT_DIR' ) ) {
			$roots[] = (string) WP_CONTENT_DIR;
		}
		if ( defined( 'WP_PLUGIN_DIR' ) ) {
			$roots[] = (string) WP_PLUGIN_DIR;
		}
		if ( defined( 'WPMU_PLUGIN_DIR' ) ) {
			$roots[] = (string) WPMU_PLUGIN_DIR;
		}
		if ( function_exists( 'get_theme_root' ) ) {
			$roots[] = (string) get_theme_root();
		}
		if ( function_exists( 'wp_upload_dir' ) ) {
			$uploads = wp_upload_dir();
			if ( is_array( $uploads ) && ! empty( $uploads['basedir'] ) ) {
				$roots[] = (string) $uploads['basedir'];
			}
		}
		if ( empty( $roots ) ) {
			$roots[] = getcwd();
		}
		if ( function_exists( 'apply_filters' ) ) {
			$filtered = apply_filters( 'cokama_tools_scan_roots', $roots );
			if ( is_array( $filtered ) && ! empty( $filtered ) ) {
				$roots = $filtered;
			}
		}
		$out = array();
		foreach ( $roots as $root ) {
			$root = (string) $root;
			if ( '' === $root ) {
				continue;
			}
			$real = realpath( $root );
			if ( false !== $real ) {
				$out[] = self::canonical( $real );
				continue;
			}
			if ( is_dir( $root ) ) {
				$out[] = self::canonical( $root );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Allowed roots that are not nested under another allowed root.
	 *
	 * Used when the UI starts a disk scan with no explicit `root`, so uploads,
	 * plugins and content that live outside ABSPATH are still walked.
	 *
	 * @return array<int,string>
	 */
	public static function outermost_allowed_roots() {
		$normed = array();
		foreach ( self::allowed_roots() as $root ) {
			$n = self::canonical( (string) $root );
			if ( '' !== $n ) {
				$normed[] = $n;
			}
		}
		$normed = array_values( array_unique( $normed ) );
		usort(
			$normed,
			static function ( $a, $b ) {
				return strlen( $a ) - strlen( $b );
			}
		);
		$out = array();
		foreach ( $normed as $path ) {
			$nested = false;
			foreach ( $out as $parent ) {
				if ( $path === $parent || 0 === strpos( $path . '/', $parent . '/' ) ) {
					$nested = true;
					break;
				}
			}
			if ( ! $nested ) {
				$out[] = $path;
			}
		}
		return $out;
	}

	/**
	 * @param string $path Path.
	 * @return string
	 */
	private static function norm( $path ) {
		if ( function_exists( 'wp_normalize_path' ) ) {
			return wp_normalize_path( $path );
		}
		return str_replace( '\\', '/', (string) $path );
	}

	/**
	 * Forward-slash path with no trailing slash. Used as SizeScanner node keys.
	 *
	 * @param string $path Path.
	 * @return string
	 */
	private static function canonical( $path ) {
		return self::norm( rtrim( (string) $path, '/\\' ) );
	}

	/**
	 * Put outermost allowed roots back on the stack if start() or a later
	 * save dropped them (moved uploads, plugins or content).
	 *
	 * @param string              $root        Primary scan root.
	 * @param array<int,string>   $stack       Directory stack.
	 * @param array<string,mixed> $nodes       Directory nodes so far.
	 * @param array<int,string>   $extra_roots Extra roots to attach at the end.
	 * @param int                 $estimated   Estimated visits.
	 * @param array<int,string>   $unread      Unreadable paths already seen.
	 * @return array{0:array<int,string>,1:array<int,string>,2:int}
	 */
	private static function enqueue_missing_outermost( $root, array $stack, array $nodes, array $extra_roots, $estimated, array $unread = array() ) {
		$root_n    = self::canonical( $root );
		$estimated = (int) $estimated;
		$skipped   = array();
		foreach ( $unread as $item ) {
			$skipped[ self::canonical( (string) $item ) ] = true;
		}
		foreach ( self::outermost_allowed_roots() as $candidate ) {
			$candidate = self::canonical( $candidate );
			if ( '' === $candidate || $candidate === $root_n ) {
				continue;
			}
			if ( ! in_array( $candidate, $extra_roots, true ) ) {
				$extra_roots[] = $candidate;
			}
			$resolved = realpath( $candidate );
			$resolved = false !== $resolved ? self::canonical( $resolved ) : $candidate;
			if ( isset( $nodes[ $candidate ] ) || isset( $nodes[ $resolved ] ) || isset( $skipped[ $candidate ] ) || isset( $skipped[ $resolved ] ) ) {
				continue;
			}
			$on_stack = false;
			foreach ( $stack as $item ) {
				if ( self::canonical( (string) $item ) === $candidate ) {
					$on_stack = true;
					break;
				}
			}
			if ( $on_stack ) {
				continue;
			}
			$stack[] = $candidate;
			++$estimated;
		}
		return array( $stack, $extra_roots, $estimated );
	}

	/**
	 * @param array<string,mixed> $state       State.
	 * @param float               $time_budget Seconds.
	 * @return array<string,mixed>
	 */
	public function step( array $state, $time_budget ) {
		$deadline     = microtime( true ) + (float) $time_budget;
		$stack        = isset( $state['stack'] ) && is_array( $state['stack'] ) ? $state['stack'] : array();
		$nodes        = isset( $state['nodes'] ) && is_array( $state['nodes'] ) ? $state['nodes'] : array();
		$unread       = isset( $state['unreadable'] ) && is_array( $state['unreadable'] ) ? $state['unreadable'] : array();
		$unread_n     = isset( $state['unreadable_count'] ) ? (int) $state['unreadable_count'] : count( $unread );
		$total_b      = isset( $state['total_bytes'] ) ? (int) $state['total_bytes'] : 0;
		$total_f      = isset( $state['total_files'] ) ? (int) $state['total_files'] : 0;
		$visited      = isset( $state['visited'] ) ? (int) $state['visited'] : 0;
		$estimated    = max( 1, isset( $state['estimated'] ) ? (int) $state['estimated'] : 1 );
		$root         = isset( $state['root'] ) ? (string) $state['root'] : '';
		$extra_roots  = isset( $state['extra_roots'] ) && is_array( $state['extra_roots'] ) ? $state['extra_roots'] : array();
		$top_files    = isset( $state['top_files'] ) && is_array( $state['top_files'] ) ? $state['top_files'] : array();
		$dead_files   = isset( $state['dead_files'] ) && is_array( $state['dead_files'] ) ? $state['dead_files'] : array();
		$dead_over    = isset( $state['dead_files_overflow'] ) ? (int) $state['dead_files_overflow'] : 0;
		$dead_obytes  = isset( $state['dead_files_overflow_bytes'] ) ? (int) $state['dead_files_overflow_bytes'] : 0;
		$max_per_step = PHP_INT_MAX;
		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Cap how many stack entries one SizeScanner step may process.
			 *
			 * @param int $max Max entries (default unlimited).
			 */
			$max_per_step = (int) apply_filters( 'cokama_tools_size_scanner_max_per_step', $max_per_step );
			if ( $max_per_step < 1 ) {
				$max_per_step = 1;
			}
		}
		$processed = 0;

		while ( $processed < $max_per_step && microtime( true ) < $deadline ) {
			if ( empty( $stack ) && ! empty( $state['scan_all_roots'] ) ) {
				list( $stack, $extra_roots, $estimated ) = self::enqueue_missing_outermost(
					$root,
					$stack,
					$nodes,
					$extra_roots,
					$estimated,
					$unread
				);
			}
			if ( empty( $stack ) ) {
				break;
			}
			$path = self::canonical( (string) array_pop( $stack ) );
			++$visited;
			++$processed;

			if ( is_link( $path ) ) {
				$resolved = realpath( $path );
				if ( false !== $resolved && is_dir( $resolved ) ) {
					$resolved = self::canonical( $resolved );
					if ( $resolved !== $path && ! isset( $nodes[ $resolved ] ) ) {
						$stack[] = $resolved;
						++$estimated;
					}
					continue;
				}
				list( $unread, $unread_n ) = self::push_unreadable( $unread, $unread_n, $path );
				continue;
			}

			if ( is_dir( $path ) ) {
				if ( ! is_readable( $path ) ) {
					list( $unread, $unread_n ) = self::push_unreadable( $unread, $unread_n, $path );
					continue;
				}
				$entries = @scandir( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				if ( false === $entries ) {
					list( $unread, $unread_n ) = self::push_unreadable( $unread, $unread_n, $path );
					continue;
				}
				$dir_bytes = 0;
				$dir_files = 0;
				$children  = array();
				foreach ( $entries as $entry ) {
					if ( '.' === $entry || '..' === $entry ) {
						continue;
					}
					$child = self::canonical( $path . '/' . $entry );
					if ( is_link( $child ) ) {
						continue;
					}
					if ( is_dir( $child ) ) {
						$stack[] = $child;
						++$estimated;
						$children[] = $child;
					} elseif ( is_file( $child ) ) {
						$size       = @filesize( $child ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
						$size       = false === $size ? 0 : (int) $size;
						$dir_bytes += $size;
						++$dir_files;
						$total_b += $size;
						++$total_f;
						$top_files = self::push_top_file( $top_files, $child, $size );
						$match     = DeadWeight::match( $child, false, $size );
						if ( null !== $match ) {
							list( $dead_files, $dead_over, $dead_obytes ) = self::push_dead_file(
								$dead_files,
								$dead_over,
								$dead_obytes,
								$child,
								$size,
								$match
							);
						}
					}
				}
				$nodes[ $path ] = array(
					'path'     => $path,
					'bytes'    => $dir_bytes,
					'files'    => $dir_files,
					'is_dir'   => true,
					'dead'     => DeadWeight::match( $path, true, $dir_bytes ),
					'children' => $children,
				);
			} elseif ( is_file( $path ) ) {
				$size     = @filesize( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$size     = false === $size ? 0 : (int) $size;
				$total_b += $size;
				++$total_f;
				$top_files = self::push_top_file( $top_files, $path, $size );
				$match     = DeadWeight::match( $path, false, $size );
				if ( null !== $match ) {
					list( $dead_files, $dead_over, $dead_obytes ) = self::push_dead_file(
						$dead_files,
						$dead_over,
						$dead_obytes,
						$path,
						$size,
						$match
					);
				}
			}
		}

		$done     = empty( $stack );
		$progress = $done ? 100 : (int) min( 99, floor( ( $visited / max( $estimated, $visited ) ) * 100 ) );

		$state['stack']                     = array_values( $stack );
		$state['nodes']                     = $nodes;
		$state['unreadable']                = $unread;
		$state['unreadable_count']          = $unread_n;
		$state['total_bytes']               = $total_b;
		$state['total_files']               = $total_f;
		$state['visited']                   = $visited;
		$state['estimated']                 = $estimated;
		$state['done']                      = $done;
		$state['progress']                  = $progress;
		$state['message']                   = $done ? Strings::get( 'scan_complete' ) : Strings::get( 'scanning' );
		$state['root']                      = $root;
		$state['extra_roots']               = $extra_roots;
		$state['scan_all_roots']            = ! empty( $state['scan_all_roots'] );
		$state['extras_enqueued']           = ! empty( $state['scan_all_roots'] ) || ! empty( $state['extras_enqueued'] );
		$state['top_files']                 = $top_files;
		$state['dead_files']                = $dead_files;
		$state['dead_files_overflow']       = $dead_over;
		$state['dead_files_overflow_bytes'] = $dead_obytes;

		if ( $done ) {
			$tree   = self::build_tree( $root, $nodes );
			$extras = $extra_roots;
			if ( ! isset( $tree['children'] ) || ! is_array( $tree['children'] ) ) {
				$tree['children'] = array();
			}
			foreach ( $extras as $extra_root ) {
				$key = self::canonical( (string) $extra_root );
				if ( ! isset( $nodes[ $key ] ) ) {
					foreach ( array_keys( $nodes ) as $nk ) {
						if ( self::canonical( (string) $nk ) === $key ) {
							$key = $nk;
							break;
						}
					}
				}
				if ( ! isset( $nodes[ $key ] ) ) {
					continue;
				}
				$branch             = self::build_tree( $key, $nodes );
				$tree['children'][] = $branch;
				$tree['bytes']     += isset( $branch['bytes'] ) ? (int) $branch['bytes'] : 0;
				$tree['files']     += isset( $branch['files'] ) ? (int) $branch['files'] : 0;
			}
			$state['tree'] = $tree;
			// Drop working sets from finished state so the option stays small.
			unset( $state['nodes'], $state['stack'], $state['extra_roots'] );
		}

		return $state;
	}

	/**
	 * @param array<int,string> $items Listed paths.
	 * @param int               $count Total count including overflow.
	 * @param string            $path  Path.
	 * @return array{0:array<int,string>,1:int}
	 */
	private static function push_unreadable( array $items, $count, $path ) {
		++$count;
		if ( count( $items ) < self::UNREADABLE_CAP ) {
			$items[] = $path;
		}
		return array( $items, $count );
	}

	/**
	 * Maintain a bounded largest-files list.
	 *
	 * @param array<int,array{path:string,bytes:int}> $items Existing.
	 * @param string                                  $path Path.
	 * @param int                                     $bytes Size.
	 * @return array<int,array{path:string,bytes:int}>
	 */
	private static function push_top_file( array $items, $path, $bytes ) {
		$bytes   = (int) $bytes;
		$items[] = array(
			'path'  => (string) $path,
			'bytes' => $bytes,
		);
		usort(
			$items,
			static function ( $a, $b ) {
				return $b['bytes'] <=> $a['bytes'];
			}
		);
		if ( count( $items ) > self::TOP_FILES_CAP ) {
			$items = array_slice( $items, 0, self::TOP_FILES_CAP );
		}
		return $items;
	}

	/**
	 * @param array<int,array<string,mixed>> $items      Listed dead files.
	 * @param int                            $over       Overflow count.
	 * @param int                            $obytes     Overflow bytes.
	 * @param string                         $path       Path.
	 * @param int                            $bytes      Size.
	 * @param array{id:string,reason:string} $dead_match Match.
	 * @return array{0:array<int,array<string,mixed>>,1:int,2:int}
	 */
	private static function push_dead_file( array $items, $over, $obytes, $path, $bytes, array $dead_match ) {
		if ( count( $items ) < self::DEAD_FILES_CAP ) {
			$items[] = array(
				'path'   => (string) $path,
				'bytes'  => (int) $bytes,
				'dead'   => $dead_match,
				'is_dir' => false,
			);
			return array( $items, $over, $obytes );
		}
		return array( $items, $over + 1, $obytes + (int) $bytes );
	}

	/**
	 * Build a nested tree keeping children only for dirs above threshold.
	 *
	 * @param string                            $root  Root path.
	 * @param array<string,array<string,mixed>> $nodes Directory nodes only.
	 * @return array<string,mixed>
	 */
	public static function build_tree( $root, array $nodes ) {
		if ( ! isset( $nodes[ $root ] ) ) {
			return array(
				'path'     => $root,
				'bytes'    => 0,
				'files'    => 0,
				'children' => array(),
			);
		}
		return self::nest( $root, $nodes );
	}

	/**
	 * @param string                            $path  Path.
	 * @param array<string,array<string,mixed>> $nodes Nodes.
	 * @return array<string,mixed>
	 */
	private static function nest( $path, array $nodes ) {
		$node     = $nodes[ $path ];
		$out      = array(
			'path'   => $path,
			'bytes'  => isset( $node['bytes'] ) ? (int) $node['bytes'] : 0,
			'files'  => isset( $node['files'] ) ? (int) $node['files'] : 0,
			'is_dir' => true,
			'dead'   => isset( $node['dead'] ) ? $node['dead'] : null,
		);
		$children = array();
		if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
			$total = $out['bytes'];
			$files = $out['files'];
			foreach ( $node['children'] as $child ) {
				if ( ! isset( $nodes[ $child ] ) ) {
					continue;
				}
				$child_tree = self::nest( $child, $nodes );
				$total     += $child_tree['bytes'];
				$files     += $child_tree['files'];
				if ( $child_tree['bytes'] >= self::CHILD_THRESHOLD || ! empty( $child_tree['dead'] ) ) {
					$children[] = $child_tree;
				}
			}
			$out['bytes'] = $total;
			$out['files'] = $files;
		}
		$out['children'] = $children;
		return $out;
	}

	/**
	 * Collect dead-weight directory matches from the finished tree.
	 *
	 * @param array<string,mixed> $tree Tree.
	 * @return array<int,array<string,mixed>>
	 */
	public static function dead_dirs_from_tree( array $tree ) {
		$out = array();
		self::walk_dead_dirs( $tree, $out );
		return $out;
	}

	/**
	 * @param array<string,mixed>            $node Node.
	 * @param array<int,array<string,mixed>> $out  Accumulator.
	 * @return void
	 */
	private static function walk_dead_dirs( array $node, array &$out ) {
		if ( ! empty( $node['dead'] ) && is_array( $node['dead'] ) ) {
			$out[] = array(
				'path'   => isset( $node['path'] ) ? (string) $node['path'] : '',
				'bytes'  => isset( $node['bytes'] ) ? (int) $node['bytes'] : 0,
				'dead'   => $node['dead'],
				'is_dir' => true,
			);
		}
		if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
			foreach ( $node['children'] as $child ) {
				if ( is_array( $child ) ) {
					self::walk_dead_dirs( $child, $out );
				}
			}
		}
	}

	/**
	 * @param array<string,mixed> $state State.
	 * @return array<string,mixed>
	 */
	public function finish( array $state ) {
		$tree       = isset( $state['tree'] ) && is_array( $state['tree'] ) ? $state['tree'] : array();
		$dead_files = isset( $state['dead_files'] ) && is_array( $state['dead_files'] ) ? $state['dead_files'] : array();
		$dead_dirs  = self::dead_dirs_from_tree( $tree );
		$dead       = array_merge( $dead_dirs, $dead_files );

		return array(
			'total_bytes'               => isset( $state['total_bytes'] ) ? (int) $state['total_bytes'] : 0,
			'total_files'               => isset( $state['total_files'] ) ? (int) $state['total_files'] : 0,
			'unreadable'                => isset( $state['unreadable'] ) ? $state['unreadable'] : array(),
			'unreadable_count'          => isset( $state['unreadable_count'] ) ? (int) $state['unreadable_count'] : 0,
			'top_files'                 => isset( $state['top_files'] ) ? $state['top_files'] : array(),
			'dead_weight'               => $dead,
			'dead_files_overflow'       => isset( $state['dead_files_overflow'] ) ? (int) $state['dead_files_overflow'] : 0,
			'dead_files_overflow_bytes' => isset( $state['dead_files_overflow_bytes'] ) ? (int) $state['dead_files_overflow_bytes'] : 0,
			'tree'                      => $tree,
		);
	}
}
