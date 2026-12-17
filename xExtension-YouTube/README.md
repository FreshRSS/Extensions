# FreshRSS - YouTube video extension

This FreshRSS extension allows you to directly watch YouTube/PeerTube videos from within subscribed channel feeds.

To use it, upload the ```xExtension-YouTube``` directory to the FreshRSS `./extensions` directory on your server and enable it on the extension panel in FreshRSS.

## Features

- Embeds Youtube videos directly in FreshRSS, instead of linking to the Youtube page
- Simplifies the subscription to channel and playlist URLs by automatically detecting their feed URL
- Optionally shows only the video thumbnail, and loads the player once it is clicked, so that the pages load faster and the players do not contact YouTube until you decide to watch a video
- Optionally uses the cookie-free domain `www.youtube-nocookie.com` for the players

You can simply add Youtube video subscriptions by pasting URLs like:
- `https://www.youtube.com/channel/UCwbjxO5qQTMkSZVueqKwxuw`
- `https://www.youtube.com/user/AndrewTrials`
- `https://www.youtube.com/playlist?list=PLbpi6ZahtOH6Blw3RGYpWkSByi_T7Rygb`

## Privacy

### The address of your FreshRSS

YouTube only plays embedded videos when the player receives the address of the page that embeds it (otherwise, it shows “Video player configuration error, Error 153”).
FreshRSS only sends its address to the sites listed in *Settings → Privacy → Sites allowed to see your server address* (FreshRSS 1.29 and later), which is empty by default.

When the player (`www.youtube.com`, or `www.youtube-nocookie.com` with the cookie-free option) is not in this list, the extension asks in the article, in place of the player, whether to allow it:

- *Yes* adds the player to this list, and loads the players
- *No* leaves the list as it is: the videos then show as their thumbnail, which opens them on YouTube.
  The extension stops asking, until you enable *Ask in the articles whether to allow YouTube to see the address of FreshRSS* again in its configuration.

You can also edit the list yourself in the privacy settings. The players of other sites, like PeerTube, play without it, so the extension does not ask for them.
The RSS output and the export of FreshRSS keep the player as before, as other readers display them.

### What is loaded before you watch a video

- By default, the player of every video displayed is loaded, with its scripts, fonts and tracking requests to YouTube and Google (e.g. `doubleclick.net`).
- With *Only load the player once the video thumbnail is clicked*, only the thumbnail of the video is loaded, from YouTube’s image server (`i.ytimg.com`, without cookies or referrer),
  and nothing else until you click it. To load the thumbnails through a proxy instead, enable the Image Proxy extension too.
- While the extension asks whether to allow the player, only this question is shown, and nothing is loaded from YouTube.
- The YouTube videos embedded in other articles (an `<iframe>` in the content of the article, not a YouTube entry) are displayed by FreshRSS, not by this extension, and are loaded as usual.

## Screenshots

With FreshRSS and an original Youtube Channel feed:
![screenshot before](https://github.com/kevinpapst/freshrss-youtube/blob/screenshot-readme/before.png?raw=true "Without this extension the video is not shown")

With activated Youtube extension:
![screenshot after](https://github.com/kevinpapst/freshrss-youtube/blob/screenshot-readme/after.png?raw=true "After activating the extension you can enjoy your video directly in the FreshRSS stream")

## Changelog

1.6.2:
- The answer to the question about the address of FreshRSS also applies to the articles opened afterwards,
  with the versions of FreshRSS that keep the content of collapsed articles in a `<template>`

1.6.1:
- The icons of the channels are now downloaded through FreshRSS, with its protections (e.g. against requests to internal addresses) and the proxy of the feed
- Requires FreshRSS 1.29.0 or later (was 1.27.0)

1.6.0:
- Added an option to only load the player once the video thumbnail is clicked
- Added a question in the articles to allow the YouTube player to see the address of FreshRSS, which it needs to play videos (“Error 153”).
  The players now respect the “Sites allowed to see your server address” privacy setting of FreshRSS
- Fixed the Image Proxy extension not proxying the thumbnails when it was enabled before this extension
- Fixed the player of videos whose link has other parameters (e.g. `&t=`)

1.5.0:
- Added the conversion of playlist URLs to their feed URL, so that playlists can be subscribed to by pasting their URL

1.4.1:
- Fixed the original thumbnail, description and enclosures of the feed being appended below the video

1.4.0:
- Added an option to disable embedding videos, e.g. to only use the channel icons and URL conversion

1.3.2:
- Fixed PHP warnings about HTML5 tags (such as `<figure>`) when displaying the feed content

1.3.1:
- Refactored registerHook calls to use first class callable syntax

0.12:
- Turkish language support added

0.11:
- Modernized codebase for latest FreshRSS release 1.23.1
- Moved from [custom repo](https://github.com/kevinpapst/freshrss-youtube) to FreshRSS official extension repo

0.10:
- Enhance feed content formatting when included
- Enhance YouTube URL matching

0.9:
- Set the extension level at "user" (**users must re-enable the extension**)
- Fix calls to unset configuration variables
- Register translations when extension is disabled

0.8:
- Automatically convert channel and username URLs to feed URLs

0.7:
- Support for PeerTube feed

0.6:
- Support cookie-less domain [youtube-nocookie.com](https://www.youtube-nocookie.com) for embedding

0.5:
- Opened "API" for external usage

0.4:
- Added option to display original feed content (currently Youtube inserts a download icon link to the video file)
- Fixed config loading

0.3:
- Added installation hints

0.2:
- Fixed "Use of undefined constant FreshRSS_Context"
