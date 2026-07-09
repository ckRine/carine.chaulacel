<?php
	$nav_cv = 'current';
	include('../common/conf.php');
?>
<!DOCTYPE html>
<html>

	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>Carine Chaulacel - Curriculum Vitae</title>
		<meta name="viewport" content="width=device-width"/>
		<meta name="description" content="CV de Carine Chaulacel"/>
		<link rel="apple-touch-icon" sizes="180x180" href="<?= STATICS_PATH ?>/image/apple-touch-icon.png">
        <link rel="icon" type="image/png" sizes="32x32" href="<?= STATICS_PATH ?>/image/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="<?= STATICS_PATH ?>/image/favicon-16x16.png">
        <link rel="manifest" href="<?= STATICS_PATH ?>/image/site.webmanifest">
		<link type="text/css" rel="stylesheet" href="<?= STATICS_PATH ?>/css/index.css" />
	</head>
	<body>
		<div class="page cv">

			<?php 
				include('../templates/header.php');
			?>
			<?php 
				include('../templates/contact.php');
			?>
				<?php 
					include('../templates/main.php');
				?>
				<?php 
					include('../templates/side.php');
				?>
		</div>
		
	</body>
</html>