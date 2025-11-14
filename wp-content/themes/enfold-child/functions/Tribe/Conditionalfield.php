<?php

	function MH_add_conditional_field ( $collection) {

		$collection->add( Tribe__Tickets_Plus__Meta__Field__Conditional::class );

		return $collection;
	}
	add_filter( 'tribe_tickets_plus_meta_field_types_collection', 'MH_add_conditional_field'  );



	/*function MH_conditional_field_render('continue', $name, $context, $echo ) {
		error_log('FILTER: tribe_template_done : ' .$name)
	}
	add_filter( 'tribe_template_done', 'MH_conditional_field_render');
	$done = apply_filters( 'tribe_template_done', null, $name, $context, $echo );
	*/
	class Tribe__Tickets_Plus__Meta__Field__Conditional extends Tribe__Tickets_Plus__Meta__Field__Abstract_Field {
		public $type = 'conditional';

		/**
		 * @inheritDoc
		 */
		public static function get_name(): ?string
		{
			return _x( 'Kondition', 'Attendee Information Conditional Field Name', 'Medahead' );
		}

		/**
		 * @inheritDoc
		 */
		public static function get_identifier() {
			return 'conditional';
		}

		public function build_extra_field_settings( $meta, $data ) {
			$conditional = isset( $data['extra'] ) && isset( $data['extra']['conditional'] ) ? $data['extra']['conditional'] : '';

			if ( $conditional ) {
				if ( ! isset( $meta['extra'] ) ) {
					$meta['extra'] = array();
				}
				$meta['extra']['conditional'] = $conditional;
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
