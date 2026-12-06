<!DOCTYPE html>
<?php
/**
 * Тема default для сайта CS:Bans
 * Main site layout
 */

/**
 * @author Craft-Soft Team
 * @package CS:Bans
 * @version 1.0 beta
 * @copyright (C)2013 Craft-Soft.ru.  All права защищены.
 * @link http://craft-soft.ru/
 * @license http://creativecommons.org/licenses/by-nc-sa/4.0/deed.ru  «Attribution-NonCommercial-ShareAlike»
 */
?>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <title><?php echo CHtml::encode($this->pageTitle); ?></title>
	<?php Yii::app()->clientScript->registerCoreScript('jquery'); ?>
        
    <meta name="viewport" content="width=1200px, initial-scale=1.0">
        
    <meta name="apple-mobile-web-app-capable" content="yes">
    
    <link rel="icon" type="image/png" href="/images/targetcs/icon.png">

<meta name="description"
      content="TargetCS Gaming CS:Bans — Counter-Strike server bans, gags, mutes, player management, server statistics and admin management.">

<meta name="keywords"
      content="TargetCS, CS:Bans, Counter-Strike, CS 1.6, game servers, server bans, player bans, gags, mutes, admin management, server statistics, player statistics">

<meta name="author"
      content="TargetCS Gaming">

<meta name="robots"
      content="index, follow">

<meta name="theme-color"
      content="#ff850a">

<meta name="color-scheme"
      content="dark">

<meta name="application-name"
      content="TargetCS Gaming CS:Bans">

<meta name="apple-mobile-web-app-capable"
      content="yes">

<meta name="apple-mobile-web-app-title"
      content="TargetCS Gaming CS:Bans">

<meta name="apple-mobile-web-app-status-bar-style"
      content="black-translucent">

<link rel="canonical"
      href="https://csbans.targetcs-gaming.org/">

<link rel="icon"
      type="image/png"
      href="https://csbans.targetcs-gaming.org/images/targetcs/icon.png">

<link rel="apple-touch-icon"
      href="https://csbans.targetcs-gaming.org/images/targetcs/icon.png">

<meta property="og:type"
      content="website">

<meta property="og:title"
      content="TargetCS Gaming CS:Bans">

<meta property="og:description"
      content="TargetCS Gaming CS:Bans — Counter-Strike server bans, gags, mutes, player management, server statistics and admin management.">

<meta property="og:url"
      content="https://csbans.targetcs-gaming.org/">

<meta property="og:site_name"
      content="TargetCS Gaming CS:Bans">

<meta property="og:locale"
      content="en_US">

<meta property="og:image"
      content="https://csbans.targetcs-gaming.org/themes/targetcs/img/og-image.png">

<meta property="og:image:secure_url"
      content="https://csbans.targetcs-gaming.org/themes/targetcs/img/og-image.png">

<meta property="og:image:type"
      content="image/png">

<meta property="og:image:width"
      content="1200">

<meta property="og:image:height"
      content="630">

<meta property="og:image:alt"
      content="TargetCS Gaming CS:Bans">

<meta name="twitter:card"
      content="summary_large_image">

<meta name="twitter:title"
      content="TargetCS Gaming CS:Bans">

<meta name="twitter:description"
      content="TargetCS Gaming CS:Bans — Counter-Strike server bans, gags, mutes, player management, server statistics and admin management.">

<meta name="twitter:image"
      content="https://csbans.targetcs-gaming.org/themes/targetcs/img/og-image.png">

<meta name="twitter:image:alt"
      content="TargetCS Gaming CS:Bans">
        
    <link href="<?php echo Yii::app()->theme->baseUrl; ?>/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo Yii::app()->theme->baseUrl; ?>/css/bootstrap-responsive.min.css" rel="stylesheet">

    <link href="<?php echo Yii::app()->theme->baseUrl; ?>/css/font-awesome.min.css" rel="stylesheet">
    <link href="//fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=JetBrains+Mono:wght@400;500;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="<?php echo Yii::app()->theme->baseUrl; ?>/css/style.css" rel="stylesheet">
    <link href="<?php echo Yii::app()->theme->baseUrl; ?>/css/style-responsive.css" rel="stylesheet">

    <!-- Le HTML5 shim, for IE6-8 support of HTML5 elements -->
    <!--[if lt IE 9]>
      <script src="//html5shim.googlecode.com/svn/trunk/html5.js"></script>
    <![endif]-->
  </head>
<body>

<div id="wrapper" class="clearfix">
	<div id="header">
		<div class="container">
			<div class="brand-wrap">
				<a class="brand-link" href="<?php echo Yii::app()->createUrl('/site/index')?>">
					<img src="<?php echo Yii::app()->theme->baseUrl; ?>/img/logo.png" alt="TargetCS Gaming" class="brand-logo">
					<div class="brand-text">
						<div class="brand-name">TargetCS Gaming</div>
						<div class="brand-subtitle">Bans, Gags & Admin Panel</div>
					</div>
				</a>
			</div>
		</div>
	</div>
	<div id="nav" class="clearfix">
		<div class="container">
			<ul class="main-nav">
				<?php foreach(Usermenu::getMenu() as $item):?>
				<li>
					<?php echo CHtml::link(
							CHtml::encode($item['label']),
							$item['url']
						)?>
				</li>
				<?php endforeach;?>
			</ul>
			<ul class="main-nav pull-right">
				<li class="dropdown">
					<?php if(Yii::app()->user->isguest):?>
					<a href="javascript:;" data-toggle="dropdown">
						Login
						<span class="caret"></span>
					</a>
					<ul class="dropdown-menu">
						<li>
							<p>
								<form method="post" action="<?php echo Yii::app()->createUrl('/site/login')?>" accept-charset="UTF-8">
									<input style="margin-bottom: 15px;" type="text" placeholder="Login" id="LoginForm_username" name="LoginForm[username]">
									<input style="margin-bottom: 15px;" type="password" placeholder="Password" id="LoginForm_password" name="LoginForm[password]">
									<input type="hidden" value="<?php echo Yii::app()->request->csrfToken?>" name="<?php echo Yii::app()->request->csrfTokenName?>" />
									<input class="btn btn-primary btn-block" name="yt0" type="submit" value="Login">
								</form>
							</p>
						</li>
					</ul>
					<?php else: ?>
					<a href="javascript:;" data-toggle="dropdown">
						<?php echo Yii::app()->user->name ?>
						<span class="caret"></span>
					</a>
					<ul class="dropdown-menu">
						<li>
							<?php echo CHtml::link(
									'<i class="icon-globe"></i> Admin Center',
									Yii::app()->createUrl('/admin/index')
								)
							?>
						</li>
						<li>
							<hr />
						</li>
						<li>
							<?php echo CHtml::link(
									'<i class="icon-off"></i> Logout',
									Yii::app()->createUrl('/site/logout')
								)
							?>
						</li>
					</ul>
					<?php endif; ?>
				</li>
			</ul>
		</div>
	</div>

	<div id="wrap">
		<div class="container" id="page">
			<?php if(isset($this->breadcrumbs)):?>
				<?php $this->widget('bootstrap.widgets.TbBreadcrumbs', array(
					'links'=>$this->breadcrumbs,
					'htmlOptions' => array(
						'class' => 'page-title'
					)
				)); ?>
			<?php endif?>

			<?php echo $content; ?>

			<div class="clear"></div>
			<div id="push"></div>
		</div>
	</div>
	<br />
	<div id="copyright">
		<div class="container">
			<div class="row">
				<div id="rights" class="grid-6">
					<b><?php echo CHtml::encode(Yii::app()->name)?></b>
				</div>
				<div id="totop" class="grid-6">
					© 2022-<?php echo date('Y') ?> <?php echo CHtml::link(
							'TargetCS Gaming',
							'https://targetcs-gaming.org',
							array(
								'target' => '_blank'
							)
						)
					?>
				</div>
			</div>
		</div>
	</div>
</div>
<div id="loading">
	<h1>Loading...</h1>
	<div class="circle"></div>
	<div class="circle1"></div>
</div>
<script src="<?php echo Yii::app()->theme->baseUrl; ?>/js/bootstrap.min.js"></script>
<script src="<?php echo Yii::app()->theme->baseUrl; ?>/js/theme.js"></script>
</body>
</html>