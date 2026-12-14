<?php

namespace Palasthotel\ProLitteris;

/**
 * @property  Plugin plugin
 */
class User extends _Component {
	
	public function onCreate() {
		parent::onCreate();

		add_action( 'show_user_profile', array($this, 'profile_fields'), 100 );
		add_action( 'edit_user_profile', array($this, 'profile_fields'), 100 );

		add_action( 'personal_options_update', array($this, 'save') );
		add_action( 'edit_user_profile_update', array($this, 'save') );
	}

	public function getProLitterisId($userId){
		return get_the_author_meta( Plugin::USER_META_PRO_LITTERIS_ID, $userId );
	}

	public function getProLitterisName($userId){
		return get_the_author_meta( Plugin::USER_META_PRO_LITTERIS_NAME, $userId );
	}

	public function getProLitterisSurname($userId){
		return get_the_author_meta( Plugin::USER_META_PRO_LITTERIS_SURNAME, $userId );
	}

	public function profile_fields($user){

		if(!user_can($user, "edit_posts")) return;
		$keyId = Plugin::USER_META_PRO_LITTERIS_ID;
		$keyName = Plugin::USER_META_PRO_LITTERIS_NAME;
		$keySurname = Plugin::USER_META_PRO_LITTERIS_SURNAME;
		?>
		<h3>ProLitteris</h3>
		<table class="form-table">
			<tr>
				<th>
					<label for="<?php echo esc_attr( $keyId ); ?>"><?php esc_html_e( 'Member ID', 'palasthotel-integration-for-prolitteris' ); ?></label></th>
				<td>
					<input
						type="text"
						name="<?php echo esc_attr( $keyId ); ?>"
						id="<?php echo esc_attr( $keyId ); ?>"
						value="<?php echo esc_attr( $this->getProLitterisId($user->ID)); ?>"
						class="regular-text"
					/>
				</td>
			</tr>
			<tr>
				<th>
					<label for="<?php echo esc_attr( $keyName ); ?>"><?php esc_html_e( 'First name', 'palasthotel-integration-for-prolitteris' ); ?></label></th>
				<td>
					<input
						type="text"
						name="<?php echo esc_attr( $keyName ); ?>"
						id="<?php echo esc_attr( $keyName ); ?>"
						value="<?php echo esc_attr( $this->getProLitterisName($user->ID)); ?>"
						class="regular-text"
					/>
					<p class="description"><?php esc_html_e( 'Has to match the first name stored at ProLitteris.', 'palasthotel-integration-for-prolitteris' ); ?></p>
				</td>
			</tr>
			<tr>
				<th>
					<label for="<?php echo esc_attr( $keySurname ); ?>"><?php esc_html_e( 'Last name', 'palasthotel-integration-for-prolitteris' ); ?></label></th>
				<td>
					<input
						type="text"
						name="<?php echo esc_attr( $keySurname ); ?>"
						id="<?php echo esc_attr( $keySurname ); ?>"
						value="<?php echo esc_attr( $this->getProLitterisSurname($user->ID)); ?>"
						class="regular-text"
					/>
					<p class="description"><?php esc_html_e( 'Has to match the last name stored at ProLitteris.', 'palasthotel-integration-for-prolitteris' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	public function save($user_id){

		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		// Core already checks this nonce in wp-admin/user-edit.php before firing the
		// hooks; verifying it here as well keeps the handler safe if the hooks are
		// triggered from anywhere else.
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'update-user_' . $user_id ) ) {
			return;
		}

		// The fields are only rendered if the edited user can edit posts at the time
		// the form is displayed (see profile_fields). If they were not part of the
		// form, the keys are missing from $_POST and the stored values must stay
		// untouched. Only an explicitly submitted empty field clears a value.
		$keys = array(
			Plugin::USER_META_PRO_LITTERIS_ID,
			Plugin::USER_META_PRO_LITTERIS_NAME,
			Plugin::USER_META_PRO_LITTERIS_SURNAME,
		);

		foreach ( $keys as $key ) {
			if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );

			// A member ID consists of digits only. Anything else is rejected instead of
			// being truncated (intval( "1234S" ) would silently store 1234) and leaves
			// the stored ID untouched.
			if ( Plugin::USER_META_PRO_LITTERIS_ID === $key && '' !== $value ) {
				if ( ! ctype_digit( $value ) ) {
					continue;
				}
				$value = ltrim( $value, '0' );
			}

			// An empty field or "0" clears the value (as the former empty() check did).
			if ( '' === $value || '0' === $value ) {
				delete_user_meta( $user_id, $key );
				continue;
			}

			update_user_meta( $user_id, $key, $value );
		}
	}


}
