# Cafe tutorial (Unit 5 Prototype)

**Student:** (your name)

This repo is for the **cafe tutorial** only. You follow the tutorial guide here and make a menu page, a drink page and a sign-in page for a made-up cafe. It is practice. Nothing in this repo is handed in.

Your **own prototype** is a different repo, made from a different template. You will make it at the end of the Wk18 lesson.

## How to run it

**In GitHub Codespaces**

1. Open the terminal.
2. Start the server: `bash start.sh`
3. Open `http://localhost:8000` (Codespaces shows a pop-up or a link in the Ports tab).
4. Open `/check.php` once. Every row should say Yes or show a version number.

**On a computer with no terminal (some college PCs)**

1. Double-click `start.bat` (needs a portable PHP folder named `php` next to it) and leave its window open.
2. Open `http://localhost:8000`.

## What is in each folder

| Folder or file | What goes in it |
|---|---|
| `public/` | Your pages. This is the only folder the web server shows. |
| `public/assets/` | Bootstrap (already saved here). |
| `database/` | Empty for now. Used from Week 19. |
| `public/db-view.php` | A read-only database viewer you will use from Week 19. |
| `public/db-edit.php` | A database editor (add, change, delete rows) you will use from Week 19. |
| `src/db.php` | The one place your pages get a database connection. You will use it from Week 19. |
| `evidence/` | Your practice evidence log and screenshots. |
| `start.sh`, `start.bat` | Start the server. |

## Rules

- **Type the code yourself.** Typing it is how you learn it. You will be asked to explain it.
- **Relative paths only.** Never type a path that starts `C:\` or `/home/`.
- **Made-up details only.** No real names or emails.
- **Commit at the end of every lesson**, with a message that says what you did.
- **AI code completion is switched off** in this project. Please leave it off.
- **Stop your Codespace when you finish.** Codespaces gives each GitHub account a limited number of free hours a month.
