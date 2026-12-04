### Changed

- The job that draws a build's pictures no longer lists and measures the whole pictures folder before each drawing. The folder's size is counted by each prune and each picture drawn, in the new option `cbuild_picture_bytes`, and the job prunes first only when the folder is at its 200 MB cap; the daily prune still deletes pictures unshown for 30 days (D-1777).
