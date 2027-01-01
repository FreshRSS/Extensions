# xExtension-QuickCollapse

This FreshRSS extension allows to quickly change from/to collapsed articles

To install this extension, you must upload this directory in your `./extensions` directory and enable it on the extension panel in FreshRSS.

## Changelog

* 1.0.5 Show the content of the expanded articles with the versions of FreshRSS that keep the content of collapsed articles in a `<template>`, and no error with those without `loadLazyImages()` (native lazy loading stored with the articles)
* 1.0.4 Load the lazy-loaded images, video posters and subtitles of all expanded articles, including the ones loaded later
* 1.0.3 Refactored the single registerHook call to use first class callable syntax
* 1.0 Refactored using the js_vars extension hook
* 0.2.2 Turkish language support added
* 0.1 initial version
