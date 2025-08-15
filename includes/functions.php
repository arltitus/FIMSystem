<?php
// Escape output for XSS prevention
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}
