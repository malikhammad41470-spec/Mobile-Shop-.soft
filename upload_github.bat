@echo off
echo Initializing Git repository...
git init

echo Adding remote origin...
git remote remove origin 2>nul
git remote add origin https://github.com/malikhammad41470-spec/Mobile-Shop-.soft.git

echo Adding files...
git add .

echo Committing files...
git commit -m "Upload Mobile Shop Software"

echo Renaming branch to main...
git branch -M main

echo Pushing to GitHub...
echo Note: You may be asked to sign in to GitHub if not already authenticated.
git push -u origin main

echo.
echo Process Complete!
pause
