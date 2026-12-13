<?php
/**
 * Markdown to HTML conversion for registry text.
 *
 * @package KCTS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Converts the small Markdown subset used by trial registries to HTML.
 *
 * ClinicalTrials.gov publishes summaries and eligibility criteria as
 * CommonMark: paragraphs, nested bullet and numbered lists, emphasis and
 * backslash escapes. Everything else is kept as escaped text, so the
 * output never contains markup that did not come from this class.
 *
 * @since 1.0.0
 */
class KCTS_Markdown {

	/**
	 * Marks a character that was escaped with a backslash.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const TOKEN = "\x1A";

	/**
	 * Converts Markdown text to HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text Markdown text.
	 * @return string HTML.
	 */
	public static function to_html( $text ) {
		$text  = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
		$lines = explode( "\n", $text );
		$html  = '';
		$para  = array();
		$stack = array();
		$count = count( $lines );

		for ( $i = 0; $i < $count; $i++ ) {
			$line = rtrim( str_replace( "\t", '    ', $lines[ $i ] ) );

			if ( '' === trim( $line ) ) {
				$html .= self::flush_paragraph( $para );

				// Inside a list, a blank line only ends it when the list does not go on.
				if ( $stack && ! self::list_continues( $lines, $i + 1, $stack ) ) {
					$html .= self::close_lists( $stack, -1 );
				}

				continue;
			}

			if ( preg_match( '/^(\s*)([*+\-]|\d{1,9}[.)])\s+(.*)$/', $line, $match ) && ! preg_match( '/^\s*([*\-_])(\s*\1){2,}\s*$/', $line ) ) {
				$html  .= self::flush_paragraph( $para );
				$indent = strlen( $match[1] );
				$type   = ctype_digit( substr( $match[2], 0, 1 ) ) ? 'ol' : 'ul';

				$html .= self::open_item( $stack, $indent, $type );
				$html .= self::inline( $match[3] );
				continue;
			}

			if ( $stack ) {
				$indent = strlen( $line ) - strlen( ltrim( $line ) );
				$top    = end( $stack );

				// An indented line, or one right after an item, continues that item.
				if ( $indent > $top['indent'] || ( $i > 0 && '' !== trim( $lines[ $i - 1 ] ) ) ) {
					$html .= ' ' . self::inline( trim( $line ) );
					continue;
				}

				$html .= self::close_lists( $stack, -1 );
			}

			if ( preg_match( '/^\s*(#{1,6})\s+(.*?)\s*#*$/', $line, $match ) ) {
				$html .= self::flush_paragraph( $para );
				$level = min( 6, strlen( $match[1] ) + 2 );
				$html .= '<h' . $level . '>' . self::inline( $match[2] ) . '</h' . $level . '>';
				continue;
			}

			if ( preg_match( '/^\s*([*\-_])(\s*\1){2,}\s*$/', $line ) ) {
				$html .= self::flush_paragraph( $para );
				continue;
			}

			$para[] = trim( $line );
		}

		$html .= self::flush_paragraph( $para );
		$html .= self::close_lists( $stack, -1 );

		return $html;
	}

	/**
	 * Returns a paragraph built from the collected lines and empties them.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $para Collected lines, emptied on return.
	 * @return string
	 */
	private static function flush_paragraph( array &$para ) {
		if ( ! $para ) {
			return '';
		}

		$html = '<p>' . self::inline( implode( ' ', $para ) ) . '</p>';
		$para = array();

		return $html;
	}

	/**
	 * Checks whether the next non-blank line keeps the current list open.
	 *
	 * @since 1.0.0
	 *
	 * @param string[] $lines All lines.
	 * @param int      $from  Index to start looking at.
	 * @param array[]  $stack Open lists.
	 * @return bool
	 */
	private static function list_continues( array $lines, $from, array $stack ) {
		$count = count( $lines );

		for ( $i = $from; $i < $count; $i++ ) {
			$line = str_replace( "\t", '    ', $lines[ $i ] );

			if ( '' === trim( $line ) ) {
				continue;
			}

			if ( preg_match( '/^\s*([*+\-]|\d{1,9}[.)])\s+/', $line ) ) {
				return true;
			}

			$indent = strlen( $line ) - strlen( ltrim( $line ) );

			return $indent > $stack[0]['indent'];
		}

		return false;
	}

	/**
	 * Opens a list item, opening or closing lists to match its indent.
	 *
	 * @since 1.0.0
	 *
	 * @param array[] $stack  Open lists with indent and type.
	 * @param int     $indent Indent of the item.
	 * @param string  $type   Either "ul" or "ol".
	 * @return string
	 */
	private static function open_item( array &$stack, $indent, $type ) {
		$html = '';

		while ( $stack ) {
			$top = end( $stack );

			if ( $indent > $top['indent'] ) {
				// A deeper item starts a nested list inside the open item.
				$stack[] = array(
					'indent' => $indent,
					'type'   => $type,
				);

				return $html . '<' . $type . '><li>';
			}

			if ( $indent === $top['indent'] || 1 === count( $stack ) ) {
				if ( $top['type'] === $type ) {
					return $html . '</li><li>';
				}

				array_pop( $stack );
				$html .= '</li></' . $top['type'] . '>';

				break;
			}

			array_pop( $stack );
			$html .= '</li></' . $top['type'] . '>';
		}

		$stack[] = array(
			'indent' => $indent,
			'type'   => $type,
		);

		return $html . '<' . $type . '><li>';
	}

	/**
	 * Closes open lists down to a given depth.
	 *
	 * @since 1.0.0
	 *
	 * @param array[] $stack Open lists.
	 * @param int     $keep  Number of lists to keep open, -1 to close all.
	 * @return string
	 */
	private static function close_lists( array &$stack, $keep ) {
		$html = '';
		$open = count( $stack );
		$keep = max( 0, $keep );

		for ( ; $open > $keep; $open-- ) {
			$top   = array_pop( $stack );
			$html .= '</li></' . $top['type'] . '>';
		}

		return $html;
	}

	/**
	 * Converts inline Markdown: escapes, emphasis and code spans.
	 *
	 * @since 1.0.0
	 *
	 * @param string $text Text of one paragraph or item.
	 * @return string
	 */
	private static function inline( $text ) {
		$token = self::TOKEN;

		// Backslash escapes become tokens so emphasis rules skip them.
		$text = preg_replace_callback(
			'/\\\\([!-\/:-@\[-`{-~])/',
			static function ( $matches ) use ( $token ) {
				return $token . ord( $matches[1] ) . $token;
			},
			(string) $text
		);

		$text = htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $text );
		$text = preg_replace( '/(\*\*|__)(?=\S)(.+?)(?<=\S)\1/', '<strong>$2</strong>', $text );
		$text = preg_replace( '/(?<![\w*])\*(?=\S)([^*]+?)(?<=\S)\*(?!\w)/', '<em>$1</em>', $text );
		$text = preg_replace( '/(?<![\w_])_(?=\S)([^_]+?)(?<=\S)_(?!\w)/', '<em>$1</em>', $text );

		return preg_replace_callback(
			'/' . $token . '(\d+)' . $token . '/',
			static function ( $matches ) {
				return htmlspecialchars( chr( (int) $matches[1] ), ENT_QUOTES, 'UTF-8' );
			},
			$text
		);
	}
}
