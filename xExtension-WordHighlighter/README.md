# WordHighlighter extension

A FreshRSS extension which give ability to highlight user-defined words.

## Usage

To use it, upload this directory in your `./extensions` directory and enable it on the extension panel in FreshRSS. You can add words to be highlighted by clicking on the manage button ⚙️.
See also official docs at freshrss.github.io/FreshRSS/en/admins/15_extensions.html

## Preview

Light theme:

![snapshot](./snapshot.png)

<!-- markdownlint-disable -->
<details>
  <summary>click to see example screenshot in dark theme</summary>

![snapshot-dark-theme](./snapshot-dark.png)

</details>
<!-- markdownlint-enable -->

## Changelog

- 0.0.6 Settings are stored in the user configuration instead of files
  written into the extension directory, so the extension works with a
  read-only `extensions/` folder (no more "config file is not writable"
  error) and no JavaScript file is generated at runtime.
  Security: the `static/config.<user>.js` files of previous versions could
  be read by anyone without login. After the update, the first page opened
  by any logged-in user copies the settings of all users into their user
  configuration, and deletes `static/config.<user>.json` and
  `static/config.<user>.js` (and `static/config-words.<user>.txt` and
  `static/config-words.<user>.js` of versions before 0.0.2; if they cannot
  be deleted, a warning naming them is logged for the administrators:
  delete them by hand;
  opening the configuration of the extension tries them again).
  Settings reach the script through `js_vars`.
  Fixed highlighting intermittently not starting: the script is loaded
  `async` and could run before `#stream` was parsed; it now waits for
  `DOMContentLoaded`. The word list textarea is now escaped.
  Highlighting now works on every page with articles (it stopped with
  `?c=index` in the URL), and in the panel of the global view.
- 0.0.3 Turkish language support added.
- 0.0.2 use `json` for storing configuration, add more configuration options
  (enable_in_article, enable_logs, case_sensitive, separate_word_search)
  and refactored & simplified code.
- 0.0.1 initial version (as a proper FreshRSS extension)
