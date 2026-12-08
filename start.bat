@echo off
title Loup-Garou - Serveur + Tailscale Funnel
cd /d "%~dp0"

echo [1/3] Preparation des images de profil...
if exist "public\storage\" (
	echo Le lien public des images existe deja.
) else (
	php artisan storage:link --no-interaction
	if errorlevel 1 (
		echo Impossible de creer le lien public des images.
		pause
		exit /b 1
	)
)
echo.

php artisan avatars:optimize --no-interaction
echo.

echo [2/3] Ouverture du site sur internet via Tailscale Funnel...
tailscale funnel --bg 8000
echo.

echo [3/3] Demarrage du serveur Laravel sur http://127.0.0.1:8000
echo Laisse cette fenetre ouverte. Ctrl+C pour arreter le serveur.
echo.

php artisan serve --host=127.0.0.1 --port=8000

echo.
echo Le serveur s'est arrete. Fermeture du funnel...
tailscale funnel reset
pause