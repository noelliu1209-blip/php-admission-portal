# Local installation
Use Linux, macOS or WSL with Docker running, Compose v2 supporting --wait, Bash, OpenSSL and internet for the first image build. From this directory run `bash setup.sh`. The script creates a private .env on first use. Keep it with this installation. Port 8080 must be free. For a parallel trial set both WEB_PORT and COMPOSE_PROJECT_NAME to unique values.

Visit http://127.0.0.1:8080/ and use a row from samples/applicants.csv. Attach samples/application.pdf and samples/introduction.mp4, tick the acknowledgement and submit. Refresh the receipt, open the PDF and seek in the video. Cookies, JavaScript and a compatible media decoder are needed.

Use `docker compose ps` to check readiness. The SQL schema runs on first initialization only. Use `docker compose stop` to pause. Run setup again to restart. To permanently erase all submissions in this trial, run `docker compose down -v`. Do not publish this local setup on the internet.

## Overload controls
Use .env.example as a reference after setup. Keep DB_PASS private. Run bash setup.sh after changing limits. Switch modes with `docker compose exec -T web php /var/www/src/ops.php peak`. Other commands are status, emergency, maintenance and normal. Only the basic profile is required. See [the runbook](../docs/OPERATIONS.md) in the repository or OPERATIONS.md in the ZIP for optional processing and recovery.

## Live settings (v1.2)
From this directory run `bash ops.sh status`, then for example `bash ops.sh set active_uploads 3`. Use `bash ops.sh unset active_uploads` to return to the mode default within the environment ceiling. In worker mode use `bash ops.sh pause processing` and `bash ops.sh resume processing`. These operations do not restart Docker. The initial upgrade requires setup.sh once.
