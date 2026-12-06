<?php

if (is_readable('vendor/autoload.php')) {
    require 'vendor/autoload.php';
} else {
    require_once 'IO/Exif.php';
}

$options = getopt("f:");

function usage() {
    fprintf(STDERR, "Usage: php exifrebuild.php -f <exif_file> > <output_file>\n");
    fprintf(STDERR, "ex) php exifrebuild.php -f input.exif > output.exif\n");
}

if (isset($options['f']) === false) {
    usage();
    exit(1);
}

$exiffile = $options['f'];
if ($exiffile === "-") {
    $exiffile = "php://stdin";
} else if (is_readable($exiffile) === false) {
    usage();
    exit(1);
}
$exifdata = file_get_contents($exiffile);

$exif = new IO_Exif();
try {
    $exif->parse($exifdata);
    $out = $exif->build();
} catch (Exception $e) {
    fprintf(STDERR, "%s\n", $e->getMessage());
    exit(1);
}
echo $out;
