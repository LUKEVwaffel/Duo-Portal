<?php
defined( 'ABSPATH' ) || exit;

/**
 * Invoices repository.
 *
 * Owns invoices and their line items. Extracted from Duo_DB.
 */
class Duo_Repo_Invoices {

	public static function get_invoices( int $client_id ): array {
		global $wpdb;
		$invoices = Duo_DB::table( 'invoices' );
		$items    = Duo_DB::table( 'invoice_items' );
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$invoices} WHERE client_id = %d ORDER BY created_at DESC", $client_id ) );
		foreach ( $rows as $inv ) {
			$inv->line_items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$items} WHERE invoice_id = %d ORDER BY id ASC", $inv->id ) );
		}
		return $rows;
	}

	public static function get_invoice( int $id ): ?object {
		global $wpdb;
		$inv = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . Duo_DB::table( 'invoices' ) . " WHERE id = %d", $id ) );
		if ( $inv ) {
			$inv->line_items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . Duo_DB::table( 'invoice_items' ) . " WHERE invoice_id = %d ORDER BY id ASC", $id ) );
		}
		return $inv;
	}

	public static function create_invoice( int $client_id, array $data ): ?object {
		global $wpdb;
		$wpdb->insert( Duo_DB::table( 'invoices' ), array(
			'client_id'  => $client_id,
			'title'      => $data['title'],
			'amount'     => $data['amount'] ?? 0,
			'due_date'   => $data['due_date'] ?? null,
			'status'     => 'draft',
			'notes'      => $data['notes'] ?? null,
			'created_at' => current_time( 'mysql' ),
		) );
		$invoice_id = (int) $wpdb->insert_id;
		if ( ! $invoice_id ) return null;
		if ( ! empty( $data['line_items'] ) ) {
			foreach ( $data['line_items'] as $item ) {
				$wpdb->insert( Duo_DB::table( 'invoice_items' ), array(
					'invoice_id'  => $invoice_id,
					'description' => sanitize_text_field( $item['description'] ?? '' ),
					'quantity'    => (float) ( $item['quantity'] ?? 1 ),
					'unit_price'  => (float) ( $item['unit_price'] ?? 0 ),
				) );
			}
		}
		return self::get_invoice( $invoice_id );
	}

	public static function update_invoice( int $id, array $fields ): bool {
		global $wpdb;
		$allowed = array( 'title', 'amount', 'due_date', 'status', 'notes' );
		$update  = array();
		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $fields ) ) {
				$update[ $key ] = $fields[ $key ];
			}
		}
		if ( empty( $update ) ) return false;
		return (bool) $wpdb->update( Duo_DB::table( 'invoices' ), $update, array( 'id' => $id ) );
	}

	public static function delete_invoice( int $id ): void {
		global $wpdb;
		$wpdb->delete( Duo_DB::table( 'invoice_items' ), array( 'invoice_id' => $id ) );
		$wpdb->delete( Duo_DB::table( 'invoices' ), array( 'id' => $id ) );
	}
}
