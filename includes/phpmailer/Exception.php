<?php
namespace PHPMailer\PHPMailer;
class Exception extends \Exception {
    public function errorMessage() {
        return '<strong>' . htmlspecialchars($this->getMessage(), ENT_COMPAT | ENT_HTML401, 'UTF-8') . '</strong><br />' . "\n";
    }
}
