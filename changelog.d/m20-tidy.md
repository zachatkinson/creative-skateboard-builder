### Added

- For developers: `tools/land-done.sh <milestone branch> <worktree>...`, the landing's last step, removes each lane's worktree, branch and own wp-env sites once its commits are on the pushed milestone branch, and refuses while the landing isn't pushed (D-2720).
- For developers: `tools/release-tidy.sh <tag>` puts the main checkout on main and fast-forwards it, removes each worktree whose commits are all in the tag, and lists the branches with commits the tag lacks, deleting none (D-2721).
- For developers: `tools/tidy.sh --report` lists the worktrees and whether each has landed, the branches in neither main nor the milestone's branch, this project's wp-env sites whose checkout is gone, the main checkout's branch and the free disk, and deletes nothing (D-2722).

### Fixed

- For developers: Firefox's scratch homes go when a browser run ends, and `tools/worktree-done.sh` clears a worktree's macOS ACLs before removing it, so the deny-delete ACL Firefox's Library carries no longer stops a worktree from going (D-2723).
