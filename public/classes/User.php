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
					<label for="<?php echo $keyId; ?>">Member ID</label></th>
				<td>
					<input
						type="text"
						name="<?php echo $keyId; ?>"
						id="<?php echo $keyId; ?>"
						value="<?php echo esc_attr( $this->getProLitterisId($user->ID)); ?>"
						class="regular-text"
					/>
				</td>
			</tr>
			<tr>
				<th>
					<label for="<?php echo $keyName; ?>">Vorname</label></th>
				<td>
					<input
						type="text"
						name="<?php echo $keyName; ?>"
						id="<?php echo $keyName; ?>"
						value="<?php echo esc_attr( $this->getProLitterisName($user->ID)); ?>"
						class="regular-text"
					/>
					<p class="description">Der Vorname muss mit dem bei ProLitteris hinterlegten Vorname übereinstimmen.</p>
				</td>
			</tr>
			<tr>
				<th>
					<label for="<?php echo $keySurname; ?>">Nachname</label></th>
				<td>
					<input
						type="text"
						name="<?php echo $keySurname; ?>"
						id="<?php echo $keySurname; ?>"
						value="<?php echo esc_attr( $this->getProLitterisSurname($user->ID)); ?>"
						class="regular-text"
					/>
					<p class="description">Der Nachname muss mit dem bei ProLitteris hinterlegten Nachname übereinstimmen.</p>
				</td>
			</tr>
		</table>
		<?php
	}

	public function save($user_id){

		if ( !current_user_can( 'edit_user', $user_id ) )
			return;

		// The fields are only rendered for users that could edit posts at render time
		// (see profile_fields). If they were not part of the form – e.g. the role is
		// changed in the same request, or the user currently has a role without
		// edit_posts – the keys are missing from $_POST and the stored values must
		// stay untouched. Only an explicitly submitted empty field clears a value.
		$this->saveField( $user_id, Plugin::USER_META_PRO_LITTERIS_ID, 'intval' );
		$this->saveField( $user_id, Plugin::USER_META_PRO_LITTERIS_NAME, 'sanitize_text_field' );
		$this->saveField( $user_id, Plugin::USER_META_PRO_LITTERIS_SURNAME, 'sanitize_text_field' );
	}

	/**
	 * @param int $user_id
	 * @param string $key
	 * @param callable $sanitize
	 */
	private function saveField( $user_id, $key, $sanitize ) {
		if ( ! array_key_exists( $key, $_POST ) ) {
			return;
		}

		$value = trim( wp_unslash( (string) $_POST[ $key ] ) );

		// Same semantics as before: empty() treated "0" as "no value"
		if ( $value === '' || $value === '0' ) {
			delete_user_meta( $user_id, $key );
			return;
		}

		update_user_meta( $user_id, $key, call_user_func( $sanitize, $value ) );
	}


}
