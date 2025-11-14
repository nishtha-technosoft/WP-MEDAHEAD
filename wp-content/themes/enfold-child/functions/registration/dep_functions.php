<?php


////////// doctor number
/// Register

function add_extra_register_fields() {
    ?>
    <p>
        <label for="first_name">First Name<br />
            <input type="text" name="first_name" id="first_name" class="input" value="<?php echo esc_attr($_POST['first_name']); ?>" size="25" /></label>
    </p>
    <p>
        <label for="last_name">Last Name<br />
            <input type="text" name="last_name" id="last_name" class="input" value="<?php echo esc_attr($_POST['last_name']); ?>" size="25" /></label>
    </p>
    <p>
        <label for="doctor_number">Doctor Number<br />
            <input type="text" name="doctor_number" id="doctor_number" class="input" value="<?php echo esc_attr($_POST['doctor_number']); ?>" size="25" /></label>
    </p>
    <p>
        <label for="birthdate">Birthdate<br />
            <input type="date" name="birthdate" id="birthdate" class="input" value="<?php echo esc_attr($_POST['birthdate']); ?>" size="25" /></label>
    </p>
    <?php
}
add_action('register_form', 'add_extra_register_fields');


/// Validate custom fields
/// default =  textdomain
///
///
/*
function validate_extra_register_fields($errors, $sanitized_user_login, $user_email) {
    if (empty($_POST['first_name'])) {
        $errors->add('first_name_error', __('<strong>ERROR</strong>: First name is required.', 'default'));
    }
    if (empty($_POST['last_name'])) {
        $errors->add('last_name_error', __('<strong>ERROR</strong>: Last name is required.', 'default'));
    }
    if (empty($_POST['doctor_number'])) {
        $errors->add('doctor_number_error', __('<strong>ERROR</strong>: Doctor number is required.', 'default'));
    }
    if (empty($_POST['birthdate'])) {
        $errors->add('birthdate_error', __('<strong>ERROR</strong>: Birthdate is required.', 'default'));
    }
    return $errors;
}
add_filter('registration_errors', 'validate_extra_register_fields', 10, 3);
*/

function validate_extra_register_fields($errors, $sanitized_user_login, $user_email) {
    if (empty($_POST['first_name'])) {
        $errors->add('first_name_error', __('<strong>ERROR</strong>: First name is required.', 'default'));
    }
    if (empty($_POST['last_name'])) {
        $errors->add('last_name_error', __('<strong>ERROR</strong>: Last name is required.', 'default'));
    }
    if (empty($_POST['doctor_number'])) {
        $errors->add('doctor_number_error', __('<strong>ERROR</strong>: Doctor number is required.', 'default'));
    } else {
        // Validate doctor number using mm_get_arztnummer
        $retrieved_number = mm_get_arztnummer($_POST['first_name'], $_POST['last_name'], $_POST['birthdate']);
        if ($retrieved_number === false) {
            $errors->add('doctor_number_error', __('<strong>ERROR</strong>: Invalid Doctor number or service unavailable.', 'default'));
        } elseif ($retrieved_number !== $_POST['doctor_number']) {
            $errors->add('doctor_number_error', __('<strong>ERROR</strong>: Doctor number does not match.', 'default'));
        }
    }
    if (!empty($_POST['birthdate'])) {
        $birthdate = DateTime::createFromFormat('Y-m-d', $_POST['birthdate']);

        if ($birthdate === false) {
            $errors->add('birthdate_error', __('<strong>ERROR</strong>: Invalid birthdate format.', 'default'));
        } else {
            $correct_birthdate_format = $birthdate->format('d.m.Y');

            // Validate doctor number using mm_get_arztnummer
            $retrieved_number = mm_get_arztnummer($_POST['first_name'], $_POST['last_name'], $correct_birthdate_format);
            if ($retrieved_number === false) {
                $errors->add('doctor_number_error', __('<strong>ERROR</strong>: Invalid Doctor number or service unavailable.', 'default'));
            } elseif ($retrieved_number !== $_POST['doctor_number']) {
                $errors->add('doctor_number_error', __('<strong>ERROR</strong>: Doctor number does not match.', 'default'));
            }
        }
    } else {
        $errors->add('birthdate_error', __('<strong>ERROR</strong>: Birthdate is required.', 'default'));
    }

    return $errors;
}
add_filter('registration_errors', 'validate_extra_register_fields', 10, 3);
///// save custom fields

function save_extra_register_fields($user_id) {
    if (isset($_POST['first_name'])) {
        update_user_meta($user_id, 'first_name', sanitize_text_field($_POST['first_name']));
    }
    if (isset($_POST['last_name'])) {
        update_user_meta($user_id, 'last_name', sanitize_text_field($_POST['last_name']));
    }
    if (isset($_POST['doctor_number'])) {
        update_user_meta($user_id, 'doctor_number', sanitize_text_field($_POST['doctor_number']));
    }
    if (isset($_POST['birthdate'])) {
        update_user_meta($user_id, 'birthdate', sanitize_text_field($_POST['birthdate']));
    }
}
add_action('user_register', 'save_extra_register_fields');