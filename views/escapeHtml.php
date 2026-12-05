<?php

function h($str): string {
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}
