; Custom NSIS hooks for Motonardo Desktop
; Ensures:
; 1) Every fresh install cleans leftover app data so the user starts cleanly at the Connection page.
; 2) Uninstalling removes ALL app files, local SQLite database, config, sessions, and caches.

!macro customInstall
  ; Stop any running Motonardo instance and its child PHP process
  nsExec::ExecToLog 'taskkill /F /IM Motonardo.exe /T'
  Sleep 400

  ; Clean any leftover data/config/database from previous installations so first launch shows the Connection page
  RMDir /r "$APPDATA\motonardo-desktop"
  RMDir /r "$LOCALAPPDATA\motonardo-desktop"
  RMDir /r "$APPDATA\Motonardo"
  RMDir /r "$LOCALAPPDATA\Motonardo"
!macroend

!macro customUnInstall
  ; Stop Motonardo and its entire child process tree (including bundled php.exe) so SQLite files are unlocked
  nsExec::ExecToLog 'taskkill /F /IM Motonardo.exe /T'
  Sleep 600

  ; Remove ALL user data, SQLite database, saved login/cookies, storage, and Electron caches
  RMDir /r "$APPDATA\motonardo-desktop"
  RMDir /r "$LOCALAPPDATA\motonardo-desktop"
  RMDir /r "$LOCALAPPDATA\motonardo-desktop-updater"
  RMDir /r "$APPDATA\Motonardo"
  RMDir /r "$LOCALAPPDATA\Motonardo"

  ; Remove any remaining files in the installation directory
  RMDir /r "$INSTDIR"
!macroend
