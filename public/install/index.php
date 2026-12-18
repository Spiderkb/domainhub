<?php
// Fizična vstopna točka za /install/ – deluje tudi brez mod_rewrite. Vso logiko izvede public/index.php.
require dirname(__DIR__) . '/index.php';
