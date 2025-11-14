<?php

	/**
	 * @src /enfold-child/functions/Tribe/RequiredCheckbox.php
	 * @desc Meta Field for a Checkbox that has to be checked first before all other Fields are visible
	 *
	 * @since 2025-01-28
	 */

	function MH_add_field_RequiredCheckbox ( $collection) {

		$collection->add( Tribe__Tickets_Plus__Meta__Field__RequiredCheckbox::class );

		return $collection;
	}
	add_filter( 'tribe_tickets_plus_meta_field_types_collection', 'MH_add_field_RequiredCheckbox'  );


	class Tribe__Tickets_Plus__Meta__Field__RequiredCheckbox extends Tribe__Tickets_Plus__Meta__Field__Abstract_Field
	{
		// public $type = 'checkbox';
		public $type = 'requiredcheckbox';

		/**
		 * @inheritDoc
		 */
		public static function get_name(): ?string
		{
			return _x( 'Vorabfrage', 'Attendee Information Field Name', 'Medahead' );
		}

		/**
		 * @inheritDoc
		 */
		public static function get_identifier(): string
		{
			return 'requiredcheckbox';
		}

		public function is_required() {
			return 'on';
		}

		public function get_hashed_options_map() {
			$map = [];
			if ( ! empty( $this->extra['options'] ) ) {
				foreach ( $this->extra['options'] as $option ) {
					$hash = esc_attr(
						$this->slug
						. '_'
						. md5( sanitize_title( $option ) )
					);

					$map[ $hash ] = $option;
				}
			}

			return $map;
		}
		/**
		 * Retrieves the value set on the given attendee ticket for the field
		 *
		 * @since 4.1
		 *
		 * @param int $attendee_id ID number of attendee post
		 *
		 * @return array
		 */
		public function get_field_value( $attendee_id ) {
			if ( ! $attendee_id ) {
				return null;
			}

			$value  = null;
			$values = (array) get_post_meta( $attendee_id, Tribe__Tickets_Plus__Meta::get_attendee_meta_fields_key( null, $attendee_id ), true );

			$value              = [];
			$hashed_options_map = $this->get_hashed_options_map();

			// Account for Checkboxes and Radios that had their keys md5 hashed (since v4.10.2)
			foreach ( $hashed_options_map as $option_hash => $option_value ) {
				if ( array_key_exists( $option_hash, $values ) ) {
					$value[] = $option_value;
				}
			}

			// Process multiple strings into Checkbox array (having values like `something_a = a + something_b = b` that would check 2 boxes for the "Something" checkboxes option)
			foreach ( $values as $v_key => $v_value ) {
				if ( $v_key === $this->slug . '_' . sanitize_title( $v_value ) ) {
					$value[] = $v_value;
				}
			}
			return $value;
		}

		public function build_extra_field_settings( $meta, $data ) {
			$options = isset( $data['extra'] ) && isset( $data['extra']['options'] ) ? $data['extra']['options'] : '';

			if ( $options ) {
				if ( ! isset( $meta['extra'] ) ) {
					$meta['extra'] = array();
				}

				if ( is_string( $options ) ) {
					$options = explode( "\n", $options );
					$options = array_map( 'trim', $options );
					//remove empty lines, don't create dummy options
					$options = array_filter( $options, 'strlen' );
				}
				$meta['extra']['options'] = $options;
			}
			return $meta;
		}

		public function save_value( $attendee_id, $field, $value ) {
		}

		/**
		 * Get the formatted value.
		 *
		 * @since 5.2.0
		 *
		 * @param string|mixed $value The current value.
		 *
		 * @return string|mixed The formatted value.
		 */
		public function get_formatted_value( $value ) {
			if ( empty( $value ) ) {
				$value = [];
			}
			return (array) $value;
		}


	}
