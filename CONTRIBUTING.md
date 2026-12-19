# Contributing to Pi Radio

Thank you for your interest in improving Pi Radio. Contributions are welcome, provided they preserve the project's focus on a lightweight, maintainable internet radio application.

## Before making a change

- For a substantial change, open an issue or discussion first to describe the problem and proposed approach.
- Keep changes focused and avoid bundling unrelated refactoring with a bug fix.
- Do not include passwords, access tokens, private keys, personal data or local network details in commits, examples, screenshots or logs.
- Do not commit local configuration, runtime data, database files or generated secrets.

## Branch and pull request workflow

1. Create a feature branch from the latest `main`; do not commit directly to `main`.
2. Make the change in that branch and use clear, descriptive commit messages.
3. Update the README or other documentation when behaviour, configuration or user-facing instructions change.
4. Run the relevant checks listed below.
5. Open a pull request against `main`. Explain the problem, the solution, any relevant security implications and the checks you ran.
6. Keep the pull request focused and respond to review feedback before it is merged.

The repository protects `main` with a ruleset that requires pull requests. Maintainers are responsible for merging approved changes.

## Checks

The GitHub Actions validation workflow currently runs PHP syntax checks and a JavaScript syntax check. You can run the same checks locally from the repository root:

```bash
find app -name '*.php' -print0 | xargs -0 -n1 php -l
node --check app/i18n.js
```

For changes affecting Docker deployment, also review the Compose configuration and, where practical, build and start the affected services in a test environment. For changes affecting playback or audio, verify them on compatible hardware when possible.

## Security issues

Please do not report exploitable security vulnerabilities in public issues. Follow the private vulnerability reporting option on the repository's **Security** tab, if available. Do not publish proof-of-concept details before a fix is available.

## Scope and compatibility

Pi Radio targets Raspberry Pi and compatible Linux systems using Docker Compose and ALSA. Avoid introducing unnecessary services, heavyweight dependencies or platform-specific assumptions. Clearly document any new dependency, required permission, exposed port or network access.
