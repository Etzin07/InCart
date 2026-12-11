@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" (
  echo ERRO: PHP do XAMPP nao encontrado em C:\xampp\php\php.exe
  echo Ajuste a variavel PHP neste arquivo para o caminho correto.
  pause
  exit /b 1
)
where powershell >nul 2>nul
if errorlevel 1 (
  echo ERRO: PowerShell nao encontrado. Baixe composer.phar manualmente em https://getcomposer.org/download/
  pause
  exit /b 1
)
echo Baixando o Composer local (nao sera instalado globalmente)...
powershell -NoProfile -ExecutionPolicy Bypass -Command "Invoke-WebRequest -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile 'composer.phar'"
if errorlevel 1 (
  echo ERRO ao baixar Composer. Verifique sua internet.
  pause
  exit /b 1
)
echo Instalando as dependencias PHP do InCart...
"%PHP%" composer.phar install --no-interaction --prefer-dist
if errorlevel 1 (
  echo ERRO ao instalar dependencias. Confira a conexao e as extensoes PHP do XAMPP.
  pause
  exit /b 1
)
echo.
echo Concluido! A pasta vendor foi criada. Agora configure app\mail_config.php.
pause
