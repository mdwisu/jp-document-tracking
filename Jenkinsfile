pipeline {
    agent any

    environment {
        PHP          = 'D:\\php-8.3.16-nts\\php.exe'
        COMPOSER_BIN = 'C:\\ProgramData\\ComposerSetup\\bin\\composer.phar'
        DEPLOY_DIR   = 'D:\\projects\\jp-document-tracking'
        APP_SITE     = 'jp-document-tracking'
        IIS_APP      = 'web.jessindo.net/jp-document-tracking'
        PATH         = "D:\\php-8.3.16-nts;${env.PATH}"
    }

    stages {

        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('Install Dependencies') {
            steps {
                bat "${PHP} -v"
                bat "${PHP} ${COMPOSER_BIN} install --no-dev --optimize-autoloader --no-interaction"
            }
        }

        stage('Prepare .env') {
            steps {
                withCredentials([file(credentialsId: 'jp-doc-env', variable: 'ENV_FILE')]) {
                    bat "copy /Y \"${ENV_FILE}\" .env"
                }
            }
        }

        stage('Migrate') {
            steps {
                bat "${PHP} artisan migrate --force"
            }
        }

        stage('Deploy ke IIS') {
            steps {
                // Copy .env production ke deploy dir lebih dulu
                withCredentials([file(credentialsId: 'jp-doc-env', variable: 'ENV_FILE')]) {
                    bat "copy /Y \"${ENV_FILE}\" \"%DEPLOY_DIR%\\.env\""
                }

                // Sync file ke deploy dir
                bat """
                    robocopy . "%DEPLOY_DIR%" /E /XO ^
                        /XD .git .claude vendor\\bin storage\\app\\documents storage\\app\\private ^
                        /XF .env Jenkinsfile ^
                        /NJH /NJS
                    IF %ERRORLEVEL% LEQ 7 EXIT /B 0
                """
            }
        }

        stage('Optimize di Deploy Dir') {
            steps {
                // Semua perintah artisan dijalankan dari deploy dir agar path cache benar
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan cache:clear"
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan config:clear"
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan route:clear"
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan view:clear"
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan config:cache"
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan view:cache"
                bat "if exist \"%DEPLOY_DIR%\\public\\storage\" rmdir /S /Q \"%DEPLOY_DIR%\\public\\storage\""
                bat "cd /d \"%DEPLOY_DIR%\" && ${PHP} artisan storage:link"
            }
        }

        stage('Recycle App Pool') {
            steps {
                bat """
                    findstr /I "php-cgi.exe php-8.3.16-nts" "%DEPLOY_DIR%\\public\\web.config"
                    C:\\Windows\\System32\\inetsrv\\appcmd list config "%IIS_APP%" /section:handlers /text:* | findstr /I "PHP_via_FastCGI php-cgi"
                    IF %ERRORLEVEL% EQU 1 echo Handler PHP 8.3 tidak muncul dari appcmd list config; cek IIS_APP atau section handlers, recycle tetap dilanjutkan.
                    EXIT /B 0
                """
                bat "C:\\Windows\\System32\\inetsrv\\appcmd recycle apppool /apppool.name:\"${APP_SITE}\""
            }
        }
    }

    post {
        success {
            echo "Deploy berhasil ke ${DEPLOY_DIR}"
        }
        failure {
            echo "Deploy GAGAL — cek log di atas"
        }
    }
}
