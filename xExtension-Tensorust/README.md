# Tensorust public feeds

Enable this user extension, then paste a public profile or a two-field job search into **Add a feed**. Append the marker shown at the end of each example to opt into Tensorust for that subscription.

* `https://www.instagram.com/nasa/#tensorust`
* `https://www.linkedin.com/jobs/search/?keywords=software%20engineer&location=United%20States#tensorust`

Ordinary links, existing feeds, and searches with extra filters stay unchanged. Use only public information. The generated subscription URL contains the username or both search terms and a FreshRSS channel label. The reader sends it to tools.tensorust.com on each refresh. It can appear in logs, backups and OPML exports. No social login or paid key is needed.

FreshRSS polls the resulting RSS feed on its regular schedule. Disabling the extension stops new conversions. **Unsubscribe from the generated feed to stop existing requests.**

Each lookup samples up to 12 visible Instagram posts or 10 public job listings. Counts and salary may be unavailable. Samples are usually cached for 15 minutes and can be stale during an outage. Items can disappear between polls. The feed homepage opens the interactive report, which offers separate paid comparisons beyond these samples.
