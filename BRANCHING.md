# Branching and Release Rules

These rules apply to every code, configuration, and documentation change in this
repository.

## Required flow

1. Make all changes land on `DEVELOPMENT` first. Push commits to `DEVELOPMENT`, or
   open a pull request targeting `DEVELOPMENT`.
2. CI runs on `DEVELOPMENT`. This branch is for collecting and validating work; it
   does not publish release images or deploy to the server.
3. Only the repository owner, Mbul (`masmbull`), may merge `DEVELOPMENT` into `main`.
   The owner reviews the changes and performs the merge manually when ready.
4. A successful CI run after that merge publishes the images and triggers deployment
   from `main`.

## Prohibited actions

- Never push commits directly to `main`.
- Never merge a pull request into `main` on the owner's behalf.
- Never configure an automatic merge, bot, or workflow to merge `DEVELOPMENT` into
  `main`.
- Do not deploy from `DEVELOPMENT`, pull requests, or any branch other than `main`.

## GitHub repository settings

The workflow files cannot enforce who is allowed to merge a branch. The repository
owner must configure a branch ruleset/protection rule for `main` that:

- requires a pull request to update `main`;
- restricts who can push or merge to the repository owner;
- requires the CI checks to pass; and
- disables bypass for other users and automation.

Set the deployment environment's allowed branch to `main`. Keep `DEVELOPMENT` as the
required target for all work before the owner promotes it.
