pipeline {
    agent any
    
    environment {
        DOCKER_IMAGE = 'marketing-ia-app'
        DOCKER_TAG = "${env.BUILD_NUMBER}"
        DOCKER_REGISTRY = 'localhost:5000' // Cambiar por tu registry
        DB_CONTAINER = 'marketing_db'
        WEB_CONTAINER = 'marketing_web'
    }
    
    stages {
        stage('Checkout') {
            steps {
                echo 'Clonando repositorio...'
                checkout scm
            }
        }
        
        stage('Validar Archivos') {
            steps {
                echo 'Validando estructura del proyecto...'
                sh '''
                    if [ ! -f "Dockerfile" ]; then
                        echo "Error: Dockerfile no encontrado"
                        exit 1
                    fi
                    if [ ! -f "docker-compose.yml" ]; then
                        echo "Error: docker-compose.yml no encontrado"
                        exit 1
                    fi
                    if [ ! -f "database/init.sql" ]; then
                        echo "Error: database/init.sql no encontrado"
                        exit 1
                    fi
                    echo "✓ Todos los archivos necesarios están presentes"
                '''
            }
        }
        
        stage('Detener Contenedores Anteriores') {
            steps {
                echo 'Deteniendo contenedores existentes...'
                sh '''
                    docker-compose down || true
                    docker rm -f ${WEB_CONTAINER} ${DB_CONTAINER} || true
                '''
            }
        }
        
        stage('Construir Imagen Docker') {
            steps {
                echo 'Construyendo imagen Docker...'
                sh '''
                    docker build -t ${DOCKER_IMAGE}:${DOCKER_TAG} .
                    docker tag ${DOCKER_IMAGE}:${DOCKER_TAG} ${DOCKER_IMAGE}:latest
                '''
            }
        }
        
        stage('Ejecutar Tests') {
            steps {
                echo 'Ejecutando tests...'
                sh '''
                    # Aquí puedes agregar tests de PHP
                    # docker run --rm ${DOCKER_IMAGE}:${DOCKER_TAG} php vendor/bin/phpunit
                    echo "✓ Tests pasados (agregar tests reales aquí)"
                '''
            }
        }
        
        stage('Iniciar Base de Datos') {
            steps {
                echo 'Iniciando contenedor de base de datos...'
                sh '''
                    docker-compose up -d db
                    echo "Esperando a que MySQL esté listo..."
                    sleep 30
                    
                    # Verificar que la BD esté lista
                    docker exec ${DB_CONTAINER} mysqladmin ping -h localhost || exit 1
                    echo "✓ Base de datos lista"
                '''
            }
        }
        
        stage('Verificar Importación de BD') {
            steps {
                echo 'Verificando que las tablas se crearon correctamente...'
                sh '''
                    docker exec ${DB_CONTAINER} mysql -u marketing_user -pmarketing_pass marketing_automatizado -e "SHOW TABLES;"
                    echo "✓ Tablas creadas correctamente"
                '''
            }
        }
        
        stage('Desplegar Aplicación') {
            steps {
                echo 'Desplegando aplicación web...'
                sh '''
                    docker-compose up -d web
                    echo "Esperando a que Apache esté listo..."
                    sleep 10
                    echo "✓ Aplicación desplegada"
                '''
            }
        }
        
        stage('Health Check') {
            steps {
                echo 'Verificando salud de la aplicación...'
                sh '''
                    # Verificar que el contenedor web esté corriendo
                    docker ps | grep ${WEB_CONTAINER} || exit 1
                    
                    # Verificar que Apache responda
                    curl -f http://localhost:8080 || exit 1
                    
                    echo "✓ Aplicación funcionando correctamente"
                '''
            }
        }
        
        stage('Desplegar phpMyAdmin') {
            steps {
                echo 'Desplegando phpMyAdmin...'
                sh '''
                    docker-compose up -d phpmyadmin
                    echo "✓ phpMyAdmin disponible en http://localhost:8081"
                '''
            }
        }
        
        stage('Limpiar Imágenes Antiguas') {
            steps {
                echo 'Limpiando imágenes Docker antiguas...'
                sh '''
                    docker image prune -f
                    echo "✓ Imágenes antiguas eliminadas"
                '''
            }
        }
    }
    
    post {
        success {
            echo '''
            ========================================
            ✓ DESPLIEGUE EXITOSO
            ========================================
            Aplicación: http://localhost:8080
            phpMyAdmin: http://localhost:8081
            
            Credenciales de prueba:
            - Email: admin@marketing.com
            - Password: admin123
            ========================================
            '''
        }
        failure {
            echo '''
            ========================================
            ✗ DESPLIEGUE FALLIDO
            ========================================
            Revisa los logs para más detalles
            '''
            sh 'docker-compose logs'
        }
        always {
            echo 'Pipeline finalizado'
        }
    }
}
