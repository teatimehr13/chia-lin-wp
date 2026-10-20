<?php
/**
 * 以 php -l 檢查主題內所有 PHP 檔（略過 vendor、node_modules），供 `composer lint` 使用.
 *
 * @package ThemeTools
 */

$lint_root   = dirname( __DIR__ );
$lint_failed = false;
$lint_count  = 0;
$lint_files  = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $lint_root, FilesystemIterator::SKIP_DOTS )
);

foreach ( $lint_files as $lint_file ) {
	$lint_path = $lint_file->getPathname();
	if ( '.php' !== substr( $lint_path, -4 ) || preg_match( '#[\\\\/](vendor|node_modules)[\\\\/]#', $lint_path ) ) {
		continue;
	}
	++$lint_count;
	$lint_output = array();
	exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $lint_path ) . ' 2>&1', $lint_output, $lint_code );
	if ( 0 !== $lint_code ) {
		$lint_failed = true;
		echo implode( PHP_EOL, $lint_output ) . PHP_EOL;
	}
}

echo ( $lint_failed ? 'PHP 語法有錯誤' : "PHP 語法檢查通過（{$lint_count} 個檔案）" ) . PHP_EOL;
exit( $lint_failed ? 1 : 0 );
