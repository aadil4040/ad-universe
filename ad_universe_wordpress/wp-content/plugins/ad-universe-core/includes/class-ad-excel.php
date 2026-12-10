<?php
/**
 * Pure-PHP OOXML Excel (.xlsx) & CSV Generator and Parser (Zero Third-Party Dependencies).
 * Uses PHP ZipArchive + SimpleXML with LIBXML_NONET against XXE injection.
 *
 * @package AD_Universe_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AD_Universe_Excel {

	/**
	 * Convert 0-based column index to Excel column letters (0 -> A, 25 -> Z, 26 -> AA).
	 */
	public static function col_letter( int $index ): string {
		$out = '';
		$n   = $index + 1;
		while ( $n > 0 ) {
			$mod = ( $n - 1 ) % 26;
			$out = chr( 65 + $mod ) . $out;
			$n   = intdiv( $n - 1, 26 );
		}
		return $out;
	}

	/**
	 * Convert Excel column letters (A, AA) to 0-based integer index.
	 */
	public static function col_index( string $letters ): int {
		$letters = strtoupper( preg_replace( '/[^A-Z]/i', '', $letters ) );
		$idx     = 0;
		$len     = strlen( $letters );
		for ( $i = 0; $i < $len; $i++ ) {
			$idx = $idx * 26 + ( ord( $letters[ $i ] ) - 64 );
		}
		return max( 0, $idx - 1 );
	}

	/**
	 * Escape cell XML content safely, removing illegal control chars and guarding formulas.
	 */
	private static function xml_safe_cell( string $val ): string {
		$safe = AD_Universe_Security::sanitize_csv_cell( $val );
		$safe = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $safe );
		return htmlspecialchars( $safe, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Build binary OOXML .xlsx workbook bytes for the given headers and rows.
	 *
	 * @param array<int,string>              $headers Header columns.
	 * @param array<int,array<int,mixed>>    $rows    Data rows.
	 */
	public static function build_xlsx_bytes( array $headers, array $rows, string $sheet_title = 'Customers' ): string {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return '';
		}
		$tmp = tempnam( sys_get_temp_dir(), 'adxlsx_' );
		if ( ! $tmp ) {
			return '';
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			@unlink( $tmp );
			return '';
		}

		$title_safe = htmlspecialchars( substr( preg_replace( '/[\\\\\\/?*\\[\\]:]/', '', $sheet_title ) ?: 'Customers', 0, 31 ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );

		$zip->addFromString(
			'[Content_Types].xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>'
		);

		$zip->addFromString(
			'_rels/.rels',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>'
		);

		$zip->addFromString(
			'xl/workbook.xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<sheets><sheet name="' . $title_safe . '" sheetId="1" r:id="rId1"/></sheets></workbook>'
		);

		$zip->addFromString(
			'xl/_rels/workbook.xml.rels',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>'
		);

		$zip->addFromString(
			'xl/styles.xml',
			'<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
			. '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFC15A38"/></patternFill></fill></fills>'
			. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
			. '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" applyFont="1" applyFill="1"/></cellXfs>'
			. '</styleSheet>'
		);

		$sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

		$all_rows = array_merge( array( $headers ), $rows );
		$r_num    = 0;
		foreach ( $all_rows as $r ) {
			++$r_num;
			$style_attr = 1 === $r_num ? ' s="1"' : '';
			$sheet     .= '<row r="' . $r_num . '">';
			$c_idx      = 0;
			foreach ( $r as $cell ) {
				$ref    = self::col_letter( $c_idx ) . $r_num;
				$val    = self::xml_safe_cell( (string) ( $cell ?? '' ) );
				$sheet .= '<c r="' . $ref . '"' . $style_attr . ' t="inlineStr"><is><t xml:space="preserve">' . $val . '</t></is></c>';
				++$c_idx;
			}
			$sheet .= '</row>';
		}
		$sheet .= '</sheetData></worksheet>';
		$zip->addFromString( 'xl/worksheets/sheet1.xml', $sheet );
		$zip->close();

		$bytes = (string) @file_get_contents( $tmp );
		@unlink( $tmp );
		return $bytes;
	}

	/**
	 * Extract rows safely from an uploaded OOXML .xlsx file.
	 *
	 * @return array<int,array<int,string>>
	 */
	public static function parse_xlsx_file( string $file_path ): array {
		if ( ! is_file( $file_path ) || ! class_exists( 'ZipArchive' ) || ! function_exists( 'simplexml_load_string' ) ) {
			return array();
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $file_path ) ) {
			return array();
		}

		$shared = array();
		$ss_xml = $zip->getFromName( 'xl/sharedStrings.xml' );
		if ( is_string( $ss_xml ) && '' !== $ss_xml ) {
			$prev = libxml_use_internal_errors( true );
			$sx   = @simplexml_load_string( $ss_xml, 'SimpleXMLElement', LIBXML_NONET );
			libxml_use_internal_errors( $prev );
			if ( $sx instanceof SimpleXMLElement ) {
				foreach ( $sx->si as $si ) {
					if ( isset( $si->t ) ) {
						$shared[] = (string) $si->t;
					} else {
						$txt = '';
						foreach ( $si->r as $run ) {
							$txt .= (string) $run->t;
						}
						$shared[] = $txt;
					}
				}
			}
		}

		$sheet_xml = $zip->getFromName( 'xl/worksheets/sheet1.xml' );
		$zip->close();
		if ( ! is_string( $sheet_xml ) || '' === $sheet_xml ) {
			return array();
		}

		$prev = libxml_use_internal_errors( true );
		$ws   = @simplexml_load_string( $sheet_xml, 'SimpleXMLElement', LIBXML_NONET );
		libxml_use_internal_errors( $prev );
		if ( ! ( $ws instanceof SimpleXMLElement ) || ! isset( $ws->sheetData ) ) {
			return array();
		}

		$rows = array();
		foreach ( $ws->sheetData->row as $row_el ) {
			$row_cells = array();
			$max_col   = -1;
			foreach ( $row_el->c as $c_el ) {
				$ref   = (string) ( $c_el['r'] ?? '' );
				$c_idx = preg_match( '/^([A-Z]+)/i', $ref, $m ) ? self::col_index( $m[1] ) : ( $max_col + 1 );
				if ( $c_idx > $max_col ) {
					$max_col = $c_idx;
				}
				$t   = (string) ( $c_el['t'] ?? '' );
				$val = '';
				if ( 's' === $t ) {
					$si_i = (int) ( $c_el->v ?? -1 );
					$val  = (string) ( $shared[ $si_i ] ?? '' );
				} elseif ( 'inlineStr' === $t ) {
					$val = isset( $c_el->is->t ) ? (string) $c_el->is->t : '';
				} else {
					$val = isset( $c_el->v ) ? (string) $c_el->v : '';
				}
				$row_cells[ $c_idx ] = trim( $val );
			}
			if ( $max_col >= 0 ) {
				$dense = array();
				for ( $i = 0; $i <= $max_col; $i++ ) {
					$dense[] = $row_cells[ $i ] ?? '';
				}
				$rows[] = $dense;
			}
		}
		return $rows;
	}
}
