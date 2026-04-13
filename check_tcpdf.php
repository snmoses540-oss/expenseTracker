<?php
echo "<h1>TCPDF Folder Check</h1>";

$tcpdf_folder = dirname(__FILE__) . '/TCPDF';
echo "Checking folder: " . $tcpdf_folder . "<br><br>";

if (is_dir($tcpdf_folder)) {
    echo "✓ TCPDF folder exists!<br><br>";
    
    // List contents of TCPDF folder
    echo "<h3>Files in TCPDF folder:</h3>";
    $files = scandir($tcpdf_folder);
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != '.' && $file != '..') {
            $full_path = $tcpdf_folder . '/' . $file;
            if (is_dir($full_path)) {
                echo "<li><strong>[DIR]</strong> $file/</li>";
                // List subdirectories
                $subfiles = scandir($full_path);
                foreach ($subfiles as $subfile) {
                    if ($subfile != '.' && $subfile != '..') {
                        echo "<li style='margin-left:20px;'>  - $subfile</li>";
                    }
                }
            } else {
                echo "<li>$file</li>";
            }
        }
    }
    echo "</ul>";
    
    // Check for main TCPDF files
    echo "<h3>Looking for TCPDF main file:</h3>";
    $possible_files = [
        'tcpdf.php',
        'tcpdf_include.php',
        'tcpdf_autoconfig.php',
        'config/tcpdf_config.php'
    ];
    
    foreach ($possible_files as $file) {
        $full_path = $tcpdf_folder . '/' . $file;
        if (file_exists($full_path)) {
            echo "<span style='color:green'>✓ Found: $file</span><br>";
        } else {
            echo "<span style='color:red'>✗ Not found: $file</span><br>";
        }
    }
    
} else {
    echo "✗ TCPDF folder does NOT exist at: $tcpdf_folder<br>";
}
?>