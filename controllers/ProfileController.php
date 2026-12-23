<?php

class ProfileController {
    private $conn;
    private $users;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->users = new User($conn);
    }

    public function show() {
        $user = require_login($this->conn);
        $roleNames = ["donor" => "Donor", "recipient" => "Recipient", "staff" => "Hospital staff", "admin" => "Admin"];
        render("profile/show", [
            "title" => "Profile | Blood Donor Finder", "scripts" => ["app.js", "profile.js"],
            "roleName" => $roleNames[$user["role"]],
        ]);
    }

    public function update() {
        require_post();
        $user = require_login($this->conn);
        $errors = [];

        $name  = input("name");
        $email = strtolower(input("email"));
        $phone = input("phone");
        $area  = ($user["role"] == "admin") ? null : input("area");
        $hospital = ($user["role"] == "staff") ? input("hospital") : $user["hospital"];

        if (empty($name)) {
            $errors[] = "Name is required.";
        } elseif (strlen($name) < 3) {
            $errors[] = "Name must contain at least 3 characters.";
        }
        if (empty($email)) {
            $errors[] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email address.";
        } elseif ($this->users->emailTaken($email, $user["id"])) {
            $errors[] = "This email is used by another account.";
        }
        if (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) { $errors[] = "Phone must look like 01700000000."; }
        if ($user["role"] == "staff" && strlen($hospital) < 3) { $errors[] = "Hospital or blood bank name is required."; }
        if ($area !== null && !in_array($area, AREAS)) { $errors[] = "Please select an area."; }
        if (count($errors) > 0) { json_errors($errors); }

        $this->users->updateInfo($user["id"], $name, $email, $phone, $area, $hospital);
        json_success("Profile updated", ["user" => [
            "name" => $name, "email" => $email, "area" => $area,
            "initials" => initials($name), "hasPhoto" => !empty($user["photo"]),
        ]]);
    }

    public function photo() {
        require_post();
        $user = require_login($this->conn);
        $errors = [];

        if (!isset($_FILES["photo"]) || $_FILES["photo"]["error"] != 0) {
            $errors[] = "Please choose a photo.";
        } else {
            $file_size = $_FILES["photo"]["size"];
            $file_tmp  = $_FILES["photo"]["tmp_name"];

            $info = @getimagesize($file_tmp);
            $allowed_types = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif"];
            if (!$info || !isset($allowed_types[$info[2]])) {
                $errors[] = "Only JPG, PNG and GIF photos are allowed.";
            }
            if ($file_size > 300 * 1024) {
                $errors[] = "Photo size must be less than 300 KB.";
            }
        }
        if (count($errors) > 0) { json_errors($errors); }

        $upload_folder = ROOT . "/uploads/";
        $new_file_name = "user" . $user["id"] . "_" . time() . "." . $allowed_types[$info[2]];
        if (!move_uploaded_file($file_tmp, $upload_folder . $new_file_name)) {
            json_errors(["Could not save the photo."]);
        }
        if ($user["photo"] && is_file($upload_folder . $user["photo"])) { unlink($upload_folder . $user["photo"]); }

        $this->users->updatePhoto($user["id"], $new_file_name);
        json_success("Photo changed", ["photo" => asset("uploads/" . $new_file_name)]);
    }

    public function password() {
        require_post();
        $user = require_login($this->conn);
        $errors = [];

        $old = $_POST["old_pass"] ?? "";
        $new = $_POST["new_pass"] ?? "";

        if (empty($old)) {
            $errors[] = "Current password is required.";
        } elseif (!password_verify($old, $user["password"])) {
            $errors[] = "Current password is wrong.";
        }
        if (empty($new)) {
            $errors[] = "New password is required.";
        } elseif (strlen($new) < 8) {
            $errors[] = "New password must contain at least 8 characters.";
        } elseif ($new === $old) {
            $errors[] = "New password must be different.";
        }
        if (count($errors) > 0) { json_errors($errors); }

        $this->users->updatePassword($user["id"], password_hash($new, PASSWORD_DEFAULT));
        json_success("Password updated");
    }

    public function delete() {
        $user = require_login($this->conn);
        if (!is_post()) { json_errors(["Wrong request."]); }

        if ($user["photo"] && is_file(ROOT . "/uploads/" . $user["photo"])) { unlink(ROOT . "/uploads/" . $user["photo"]); }
        $this->users->delete($user["id"]);
        session_unset();
        session_destroy();
        session_start();
        set_flash("Your account was deleted");
        json_success("Account deleted", ["redirect" => url("auth/register")]);
    }
}
