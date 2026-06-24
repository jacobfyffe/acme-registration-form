<?php
function csv_escape(string $value): string
{
    // Guard against CSV formula injection: if a field begins with a
    // character a spreadsheet treats as a formula, prefix a single quote.
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
        $value = "'" . $value;
    }
    return '"' . str_replace('"', '""', $value) . '"';
}

function build_csv_line(
    string $first_name,
    string $last_name,
    string $dob,
    string $gender,
    string $email,
    string $phone,
    string $address,
    string $city,
    string $state,
    int    $annual_income,
    string $contact_pref,
    string $interests,
    int    $satisfaction,
    string $notes
): string {
    $fields = [
        csv_escape($first_name),
        csv_escape($last_name),
        csv_escape($dob),
        csv_escape($gender),
        csv_escape($email),
        csv_escape($phone),
        csv_escape($address),
        csv_escape($city),
        csv_escape($state),
        csv_escape((string) $annual_income),
        csv_escape($contact_pref),
        csv_escape($interests),
        csv_escape((string) $satisfaction),
        csv_escape($notes),
    ];

    return implode(',', $fields) . "\n";
}

function process_form(): string|array
{
    $errors = [];
    $str = fn(string $key, string $default = ''): string =>
        isset($_POST[$key])
            ? trim(strip_tags((string) $_POST[$key]))
            : $default;

    /* 1. First Name */
    $first_name = $str('first_name');
    if ($first_name === '') {
        $errors[] = 'First name is required.';
    } elseif (strlen($first_name) > 60) {
        $errors[] = 'First name must be 60 characters or fewer.';
    }

    /* 2. Last Name */
    $last_name = $str('last_name');
    if ($last_name === '') {
        $errors[] = 'Last name is required.';
    } elseif (strlen($last_name) > 60) {
        $errors[] = 'Last name must be 60 characters or fewer.';
    }

    /* 3. Date of Birth */
    $dob = $str('dob');
    if ($dob === '') {
        $errors[] = 'Date of birth is required.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $errors[] = 'Date of birth must be in YYYY-MM-DD format.';
    }

    /* 4. Gender */
    $allowed_genders = ['Male', 'Female', 'Non-binary', 'Prefer not to say'];
    $gender = $str('gender');
    if ($gender === '') {
        $errors[] = 'Please select a gender.';
    } elseif (!in_array($gender, $allowed_genders, true)) {
        $errors[] = 'Invalid gender value submitted.';
    }

    /* 5. Email */
    $email = $str('email');
    if ($email === '') {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email address is not valid.';
    }

    /* 6. Phone */
    $phone = $str('phone');
    if ($phone !== '' && !preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $phone)) {
        $errors[] = 'Phone number format is not valid.';
    }

    /* 7. Street Address */
    $address = $str('address');
    if ($address === '') {
        $errors[] = 'Street address is required.';
    } elseif (strlen($address) > 160) {
        $errors[] = 'Address must be 160 characters or fewer.';
    }

    /* 8. City */
    $city = $str('city');
    if ($city === '') {
        $errors[] = 'City is required.';
    } elseif (strlen($city) > 80) {
        $errors[] = 'City must be 80 characters or fewer.';
    }

    /* 9. State / Province  */
    $state = $str('state');
    if (strlen($state) > 60) {
        $errors[] = 'State / province must be 60 characters or fewer.';
    }

    /* 10. Annual Income */
    $annual_income_raw = $str('annual_income', '0');
    if ($annual_income_raw === '') {
        $annual_income = 0;
    } else {
        $annual_income = filter_var(
            $annual_income_raw,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 9_999_999]]
        );
        if ($annual_income === false) {
            $errors[]      = 'Annual income must be a whole number between 0 and 9,999,999.';
            $annual_income = 0;
        }
    }

    /* 11. Preferred Contact Method */
    $allowed_contacts = ['Email', 'Phone', 'Mail'];
    $contact_pref = $str('contact_pref');
    if ($contact_pref === '') {
        $errors[] = 'Please select a preferred contact method.';
    } elseif (!in_array($contact_pref, $allowed_contacts, true)) {
        $errors[] = 'Invalid contact preference submitted.';
    }

    /* 12. Product Interests */
    $allowed_interests = ['Hardware', 'Software', 'Consulting', 'Support Plans', 'Training'];
    $raw_interests     = $_POST['interests'] ?? [];
    $clean_interests   = [];

    if (is_array($raw_interests)) {
        foreach ($raw_interests as $item) {
            $item = trim(strip_tags((string) $item));
            if (in_array($item, $allowed_interests, true)) {
                $clean_interests[] = $item;
            }
        }
    }

    $interests = implode('|', $clean_interests);

    /* 13. Satisfaction Rating */
    $sat_raw      = $str('satisfaction', '5');
    $satisfaction = filter_var(
        $sat_raw,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 10]]
    );
    if ($satisfaction === false) {
        $errors[]     = 'Satisfaction rating must be a whole number between 1 and 10.';
        $satisfaction = 5;
    }

    /* 14. Additional Notes */
    $notes = substr($str('notes'), 0, 1000);

    if (!empty($errors)) {
        return $errors;
    }

    return build_csv_line(
        $first_name,
        $last_name,
        $dob,
        $gender,
        $email,
        $phone,
        $address,
        $city,
        $state,
        $annual_income,
        $contact_pref,
        $interests,
        $satisfaction,
        $notes
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$result = process_form();

if (is_array($result)) {
    http_response_code(422);
    echo '<!DOCTYPE html><html lang="en"><head>'
       . '<meta charset="UTF-8"><title>ACME | Form Errors</title>'
       . '<style>'
       . 'body{font-family:sans-serif;max-width:540px;margin:60px auto;color:#222}'
       . 'h2{color:#c0392b}ul{margin-top:12px;line-height:1.8}'
       . 'a{color:#2980b9}'
       . '</style></head><body>'
       . '<h2>Please correct the following errors:</h2><ul>';
    foreach ($result as $err) {
        echo '<li>' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul>'
       . '<p><a href="javascript:history.back()">← Go back and fix</a></p>'
       . '</body></html>';
    exit;
}

$csv_line = $result;
$csv_file    = __DIR__ . '/customers.csv';
$write_header = !file_exists($csv_file) || filesize($csv_file) === 0;

$fp = fopen($csv_file, 'a');
if ($fp === false) {
    http_response_code(500);
    die('Server error: could not open customers.csv for writing.');
}

if ($write_header) {
    $header = '"first_name","last_name","dob","gender","email","phone",'
            . '"address","city","state","annual_income","contact_pref",'
            . '"interests","satisfaction","notes"' . "\n";
    fwrite($fp, $header);
}

fwrite($fp, $csv_line);
fclose($fp);

echo '<!DOCTYPE html><html lang="en"><head>'
   . '<meta charset="UTF-8"><title>ACME | Registration Complete</title>'
   . '<style>'
   . 'body{font-family:sans-serif;max-width:560px;margin:80px auto;color:#222;text-align:center}'
   . 'h1{color:#27ae60;font-size:2rem;margin-bottom:8px}'
   . 'p{color:#555;line-height:1.7}'
   . 'a{color:#2980b9}'
   . '</style></head><body>'
   . '<h1>&#10003; Registration Received</h1>'
   . '<p>Thank you for registering with ACME Inc.<br>Your information has been saved.</p>'
   . '<p style="margin-top:32px"><a href="index.html">&#8592; Back to form</a></p>'
   . '</body></html>';
exit;
?>