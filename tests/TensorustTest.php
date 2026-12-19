<?php

declare(strict_types=1);

class TensorustTestMinzExtension {
	public function init(): void {
	}
}

class_alias(TensorustTestMinzExtension::class, 'Minz_Extension');
require_once __DIR__ . '/../xExtension-Tensorust/extension.php';

$instagram = 'https://www.instagram.com/NASA/';
$jobs = 'https://www.linkedin.com/jobs/search/?';
$feeds = 'https://tools.tensorust.com/research-feeds/';
$cases = [
	$instagram . '#tensorust' => $feeds . 'instagram-posts?target=nasa&channel=freshrss',
	$jobs . 'location=New+York&amp;keywords=C%2B%2B#tensorust' => $feeds . 'linkedin-jobs?keywords=C%2B%2B&location=New+York&channel=freshrss',
];
$unconverted = [
	$instagram,
	'https://instagram.com.example.org/nasa/#tensorust',
	'https://instagram.com/p/shortcode/#tensorust',
	$jobs . 'keywords=developer&location=Paris',
	$jobs . 'keywords=developer&location=Paris&f_TPR=r86400#tensorust',
	$jobs . 'keywords=developer&location=Paris&location=Berlin#tensorust',
	$jobs . 'keywords=developer#tensorust',
];
foreach ($unconverted as $unchanged) {
	$cases[$unchanged] = $unchanged;
}
foreach ($cases as $input => $expected) {
	if (TensorustExtension::subscriptionUrl($input) !== $expected) {
		throw new RuntimeException('Unexpected conversion for ' . $input);
	}
}
