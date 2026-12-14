<?php
/**
 * Compatibility checks between selected components.
 *
 * @package PC_Builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PCB_Compatibility {

	/**
	 * Validate a full build selection.
	 *
	 * @param array $build Map of category => component array.
	 * @return array List of issues, each: array( 'level' => 'error|warning', 'message' => string ).
	 */
	public static function validate( $build ) {
		$issues = array();

		$cpu = isset( $build['cpu'] ) ? $build['cpu'] : null;
		$mobo = isset( $build['motherboard'] ) ? $build['motherboard'] : null;
		$ram = isset( $build['ram'] ) ? $build['ram'] : null;
		$psu = isset( $build['psu'] ) ? $build['psu'] : null;
		$case = isset( $build['case'] ) ? $build['case'] : null;

		// CPU socket must match motherboard socket.
		if ( $cpu && $mobo && ! empty( $cpu['socket'] ) && ! empty( $mobo['socket'] ) ) {
			if ( strtolower( $cpu['socket'] ) !== strtolower( $mobo['socket'] ) ) {
				$issues[] = array(
					'level'   => 'error',
					'message' => sprintf(
						/* translators: 1: CPU socket, 2: motherboard socket */
						__( 'The %1$s CPU is not compatible with the %2$s motherboard (socket mismatch).', 'pc-builder' ),
						esc_html( $cpu['socket'] ),
						esc_html( $mobo['socket'] )
					),
				);
			}
		}

		// RAM type must match motherboard.
		if ( $ram && $mobo && ! empty( $ram['ram_type'] ) && ! empty( $mobo['ram_type'] ) ) {
			if ( strtolower( $ram['ram_type'] ) !== strtolower( $mobo['ram_type'] ) ) {
				$issues[] = array(
					'level'   => 'error',
					'message' => sprintf(
						/* translators: 1: RAM type, 2: motherboard memory type */
						__( 'The %1$s memory is not compatible with this motherboard (%2$s only).', 'pc-builder' ),
						esc_html( $ram['ram_type'] ),
						esc_html( $mobo['ram_type'] )
					),
				);
			}
		}

		// Case form factor must support motherboard.
		if ( $case && $mobo && ! empty( $case['form_factor'] ) && ! empty( $mobo['form_factor'] ) ) {
			$order = array( 'Mini-ITX' => 1, 'Micro-ATX' => 2, 'ATX' => 3, 'E-ATX' => 4 );
			$case_max = isset( $order[ $case['form_factor'] ] ) ? $order[ $case['form_factor'] ] : 0;
			$mb_req   = isset( $order[ $mobo['form_factor'] ] ) ? $order[ $mobo['form_factor'] ] : 0;
			if ( $mb_req > $case_max ) {
				$issues[] = array(
					'level'   => 'error',
					'message' => sprintf(
						/* translators: 1: motherboard form factor, 2: case support */
						__( 'A %1$s motherboard will not fit in this %2$s case.', 'pc-builder' ),
						esc_html( $mobo['form_factor'] ),
						esc_html( $case['form_factor'] )
					),
				);
			}
		}

		// Rough PSU wattage estimate.
		if ( $psu && ! empty( $psu['wattage'] ) ) {
			$estimate = self::estimate_wattage( $build );
			if ( $estimate > $psu['wattage'] ) {
				$issues[] = array(
					'level'   => 'warning',
					'message' => sprintf(
						/* translators: 1: estimated watts, 2: PSU watts */
						__( 'Estimated power draw (~%1$sW) is close to or above this %2$sW power supply. Consider a higher-wattage unit.', 'pc-builder' ),
						(int) $estimate,
						(int) $psu['wattage']
					),
				);
			} elseif ( $estimate > $psu['wattage'] * 0.9 ) {
				$issues[] = array(
					'level'   => 'warning',
					'message' => sprintf(
						/* translators: 1: estimated watts, 2: PSU watts */
						__( 'Estimated power draw (~%1$sW) is near the limit of this %2$sW power supply.', 'pc-builder' ),
						(int) $estimate,
						(int) $psu['wattage']
					),
				);
			}
		}

		return $issues;
	}

	/**
	 * Very rough total system power draw estimate in watts.
	 *
	 * @param array $build Current build.
	 * @return int
	 */
	public static function estimate_wattage( $build ) {
		$watts = 100; // Baseline: board, RAM, storage, fans.

		if ( ! empty( $build['cpu']['wattage'] ) ) {
			$watts += (int) $build['cpu']['wattage'];
		} elseif ( ! empty( $build['cpu'] ) ) {
			$watts += 125; // Default mid-range CPU draw.
		}

		if ( ! empty( $build['gpu']['wattage'] ) ) {
			$watts += (int) $build['gpu']['wattage'];
		} elseif ( ! empty( $build['gpu'] ) ) {
			$watts += 220; // Default mid-range GPU draw.
		}

		return $watts;
	}
}