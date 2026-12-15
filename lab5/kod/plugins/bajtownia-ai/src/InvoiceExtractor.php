<?php
/**
 * Ekstrakcja danych z faktury PDF do JSON-a (Gemini czyta PDF bezpośrednio).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class InvoiceExtractor {

	const MAX_BYTES = 10 * MB_IN_BYTES;

	public static function schema(): array {
		$money  = array( 'type' => array( 'number', 'null' ) );
		$party  = array(
			'type'       => 'object',
			'properties' => array(
				'nazwa' => array( 'type' => 'string' ),
				'nip'   => array( 'type' => array( 'string', 'null' ) ),
			),
			'required'   => array( 'nazwa', 'nip' ),
		);

		return array(
			'type'       => 'object',
			'properties' => array(
				'numer'            => array( 'type' => 'string' ),
				'data_wystawienia' => array( 'type' => 'string', 'description' => 'RRRR-MM-DD' ),
				'termin_platnosci' => array( 'type' => array( 'string', 'null' ), 'description' => 'RRRR-MM-DD' ),
				'waluta'           => array( 'type' => 'string' ),
				'sprzedawca'       => $party,
				'nabywca'          => $party,
				'numer_konta'      => array( 'type' => array( 'string', 'null' ) ),
				'pozycje'          => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'nazwa'          => array( 'type' => 'string' ),
							'ilosc'          => array( 'type' => 'number' ),
							'cena_netto'     => $money,
							'stawka_vat'     => array( 'type' => 'string' ),
							'wartosc_netto'  => $money,
							'wartosc_vat'    => $money,
							'wartosc_brutto' => $money,
						),
						'required'   => array( 'nazwa', 'ilosc', 'cena_netto', 'stawka_vat', 'wartosc_netto', 'wartosc_vat', 'wartosc_brutto' ),
					),
				),
				'suma_netto'       => $money,
				'suma_vat'         => $money,
				'suma_brutto'      => $money,
			),
			'required'   => array( 'numer', 'data_wystawienia', 'termin_platnosci', 'waluta', 'sprzedawca', 'nabywca', 'numer_konta', 'pozycje', 'suma_netto', 'suma_vat', 'suma_brutto' ),
		);
	}

	/** @return array{data: array, tokens: int[], model: string, seconds: float} */
	public function extract( string $file ): array {
		if ( ! is_readable( $file ) || filesize( $file ) > self::MAX_BYTES ) {
			throw new \RuntimeException( 'Plik nie istnieje albo jest większy niż 10 MB.' );
		}
		$bytes = file_get_contents( $file );
		if ( ! str_starts_with( $bytes, '%PDF' ) ) {
			throw new \RuntimeException( 'To nie jest plik PDF.' );
		}

		$result = ( new GeminiClient() )->json(
			Prompts::get( 'invoice', 'v1' ),
			array(
				array(
					'inline_data' => array(
						'mime_type' => 'application/pdf',
						'data'      => base64_encode( $bytes ),
					),
				),
				array( 'text' => 'Odczytaj dane z tej faktury.' ),
			),
			self::schema(),
			0.0,
			'faktura'
		);

		return array(
			'data'    => $result['data'],
			'tokens'  => array( $result['input_tokens'], $result['output_tokens'] ),
			'model'   => $result['model'],
			'seconds' => $result['seconds'],
		);
	}
}
