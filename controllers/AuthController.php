<?php

class AuthController {
    private $conn;
    private $users;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->users = new User($conn);
    }

    public function login() {
        $me = current_user($this->conn);
        if ($me) { redirect(home_page($me["role"])); }

        if (is_post()) {
            $errors = [];
            $email    = strtolower(input("email"));
            $password = $_POST["password"] ?? "";

            if (empty($email)) {
                $errors[] = "Email is required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email address.";
            }
            if (empty($password)) {
                $errors[] = "Password is required.";
            }

            if (count($errors) == 0) {
                $user = $this->users->findByEmail($email);
                if (!$user || !password_verify($password, $user["password"])) {
                    $errors[] = "Wrong email or password.";
                } elseif ($user["status"] == "pending") {
                    $errors[] = "Your account is waiting for admin approval.";
                } elseif ($user["status"] == "blocked") {
                    $errors[] = "This account is blocked.";
                }
            }
            if (count($errors) > 0) { json_errors($errors); }

            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["id"];

            if (isset($_POST["remember"])) {
                setcookie("remember_email", $email, time() + REMEMBER_DAYS * 24 * 60 * 60, base_path() . "/");
            } else {
                setcookie("remember_email", "", time() - 3600, base_path() . "/");
            }
            json_success("Welcome back!", ["redirect" => url(home_page($user["role"]))]);
        }

        $reason = (input("reason") == "login") ? "Please login first" : "";
        render("auth/login", [
            "title" => "Login | Blood Donor Finder", "bodyClass" => "auth-body", "scripts" => ["app.js", "login.js"],
            "reason" => $reason,
            "rememberedEmail" => $_COOKIE["remember_email"] ?? "",
        ], false);
    }

    public function register() {
        $me = current_user($this->conn);
        if ($me) { redirect(home_page($me["role"])); }

        if (is_post()) {
            $errors = [];
            $role     = input("role");
            $name     = input("name");
            $email    = strtolower(input("email"));
            $phone    = input("phone");
            $hospital = input("hospital");
            $blood    = input("blood_group");
            $area     = input("area");
            $last     = input("last_donated");
            $password = $_POST["password"] ?? "";
            $confirm  = $_POST["confirm"] ?? "";
            $code     = $_POST["admin_code"] ?? "";
            $needsBlood = ($role == "donor" || $role == "recipient");

            if (!in_array($role, ["donor", "recipient", "staff", "admin"])) {
                $errors[] = "Please choose an account type.";
            }
            if (empty($name)) {
                $errors[] = "Name is required.";
            } elseif (strlen($name) < 3) {
                $errors[] = "Name must contain at least 3 characters.";
            }
            if (empty($email)) {
                $errors[] = "Email is required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Invalid email address.";
            } elseif ($this->users->emailTaken($email)) {
                $errors[] = "This email is already registered.";
            }
            if (empty($phone)) {
                $errors[] = "Phone number is required.";
            } elseif (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
                $errors[] = "Phone must look like 01700000000.";
            }
            if ($role == "staff" && strlen($hospital) < 3) {
                $errors[] = "Hospital or blood bank name is required.";
            }
            if ($needsBlood && !in_array($blood, GROUPS)) {
                $errors[] = "Please select your blood group.";
            }
            if ($role != "admin" && !in_array($area, AREAS)) {
                $errors[] = "Please select your area.";
            }
            if ($role == "donor" && !empty($last) && strtotime($last) > time()) {
                $errors[] = "Last donation date cannot be in the future.";
            }
            if ($role == "admin" && $code !== ADMIN_CODE) {
                $errors[] = "Wrong admin access code.";
            }
            if (empty($password)) {
                $errors[] = "Password is required.";
            } elseif (strlen($password) < 8) {
                $errors[] = "Password must contain at least 8 characters.";
            } elseif ($password !== $confirm) {
                $errors[] = "Passwords do not match.";
            }
            if (!isset($_POST["terms"])) {
                $errors[] = "Please tick the agreement box.";
            }
            if (count($errors) > 0) { json_errors($errors); }

            $this->users->create([
                "name" => $name, "email" => $email, "phone" => $phone,
                "password" => password_hash($password, PASSWORD_DEFAULT),
                "role" => $role,
                "blood_group" => $needsBlood ? $blood : null,
                "area" => ($role == "admin") ? null : $area,
                "hospital" => ($role == "staff") ? $hospital : null,
                "last_donated" => ($role == "donor" && !empty($last)) ? $last : null,
                "status" => ($role == "staff") ? "pending" : "active",
            ]);

            if ($role == "staff") {
                $notif = new Notification($this->conn);
                $notif->addToMany($this->users->idsByRole("admin"), "New staff account waiting for approval: " . $name);
                set_flash("Account created. You can sign in after the admin approves it.");
            } else {
                set_flash("Account created! You can sign in now.");
            }
            json_success("Account created!", ["redirect" => url("auth/login")]);
        }

        render("auth/register", [
            "title" => "Register | Blood Donor Finder", "bodyClass" => "auth-body", "scripts" => ["app.js", "register.js"],
        ], false);
    }

    public function reset() {
        render("auth/reset", [
            "title" => "Reset Password | Blood Donor Finder", "bodyClass" => "reset-body", "scripts" => ["app.js", "reset.js"],
            "step" => isset($_SESSION["reset_user_id"]) ? 2 : 1,
        ], false);
    }

    public function resetVerify() {
        require_post();
        $errors = [];
        $email = strtolower(input("email"));
        $phone = input("phone");

        if (empty($email)) { $errors[] = "Email is required."; }
        if (empty($phone)) { $errors[] = "Phone number is required."; }
        if (count($errors) > 0) { json_errors($errors); }

        $found = $this->users->findByContact($email, $phone);
        if (!$found) { json_errors(["No account matches this email and phone number."]); }

        $_SESSION["reset_user_id"] = $found["id"];
        json_success("Account verified. Now set a new password.");
    }

    public function resetSave() {
        require_post();
        $errors = [];
        $pass    = $_POST["new_pass"] ?? "";
        $confirm = $_POST["confirm_pass"] ?? "";

        if (!isset($_SESSION["reset_user_id"])) {
            $errors[] = "Please verify your account first.";
        }
        if (empty($pass)) {
            $errors[] = "New password is required.";
        } elseif (strlen($pass) < 8) {
            $errors[] = "Password must contain at least 8 characters.";
        } elseif ($pass !== $confirm) {
            $errors[] = "Passwords do not match.";
        }
        if (count($errors) > 0) { json_errors($errors); }

        $this->users->updatePassword($_SESSION["reset_user_id"], password_hash($pass, PASSWORD_DEFAULT));
        unset($_SESSION["reset_user_id"]);
        set_flash("Password changed! Please sign in with the new password.");
        json_success("Password changed!", ["redirect" => url("auth/login")]);
    }

    public function logout() {
        session_unset();
        session_destroy();
        header("Location: " . url("auth/login"));
        exit;
    }
}
