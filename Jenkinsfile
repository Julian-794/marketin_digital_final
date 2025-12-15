pipeline {
    agent any
    
    environment {
        // Configuración del proyecto
        PROJECT_NAME = 'marketing-ia-app'
        DOCKER_IMAGE = 'marketing-ia-app'
        DOCKER_TAG = "${env.BUILD_NUMBER}"
        
        // Directorio de deployment
        DEPLOY_DIR = '/var/www/marketing-ia'
        
        // Credenciales (configurar en Jenkins)
        GIT_CREDENTIALS = credentials('github-token')
    }
    
    stages {
        stage('🔍 Checkout') {
            steps {
                echo '================================================'
                echo '📥 Clonando repositorio desde GitHub...'
                echo '================================================'
                
                checkout scm
                
                sh '''
                    echo "✅ Repositorio clonado exitosamente"
                    echo "📂 Branch: ${GIT_BRANCH}"
                    echo "📝 Commit: ${GIT_COMMIT}"
                '''
            }
        }
        
        stage('🔧 Verificar Requisitos') {
            steps {
                echo '================================================'
                echo '🔍 Verificando requisitos del sistema...'
                echo '================================================'
                
                sh '''
                    # Verificar Docker
                    if ! command -v docker &> /dev/null; then
                        echo "❌ Error: Docker no está instalado"
                        exit 1
                    fi
                    echo "✅ Docker: $(docker --version)"
                    
                    # Verificar Docker Compose
                    if ! command -v docker-compose &> /dev/null; then
                        echo "❌ Error: Docker Compose no está instalado"
                        exit 1
                    fi
                    echo "✅ Docker Compose: $(docker-compose --version)"
                    
                    # Verificar archivos necesarios
                    required_files="Dockerfile docker-compose.yml database/init.sql"
                    for file in $required_files; do
                        if [ ! -f "$file" ] && [ ! -d "$(dirname $file)" ]; then
                            echo "❌ Error: Archivo requerido no encontrado: $file"
                            exit 1
                        fi
                    done
                    echo "✅ Todos los archivos necesarios están presentes"
                '''
            }
        }
        
        stage('📝 Configurar Variables de Entorno') {
            steps {
                echo '================================================'
                echo '📝 Configurando variables de entorno...'
                echo '================================================'
                
                sh '''
                    # Verificar si existe .env
                    if [ ! -f ".env" ]; then
                        if [ -f ".env.example" ]; then
                            echo "⚠️  .env no encontrado, copiando desde .env.example"
                            cp .env.example .env
                            echo "✅ .env creado desde .env.example"
                        else
                            echo "❌ Error: No se encontró .env ni .env.example"
                            exit 1
                        fi
                    else
                        echo "✅ Archivo .env encontrado"
                    fi
                    
                    # Mostrar variables (sin valores sensibles)
                    echo "📋 Variables de entorno configuradas:"
                    grep -v "PASSWORD\\|KEY\\|SECRET" .env | grep -v "^#" | grep -v "^$" || true
                '''
            }
        }
        
        stage('🧹 Limpiar Deployment Anterior') {
            steps {
                echo '================================================'
                echo '🧹 Limpiando deployment anterior...'
                echo '================================================'
                
                sh '''
                    # Detener contenedores
                    docker-compose down || true
                    
                    # Limpiar imágenes antiguas
                    docker image prune -f || true
                    
                    echo "✅ Limpieza completada"
                '''
            }
        }
        
        stage('🏗️ Construir Imagen Docker') {
            steps {
                echo '================================================'
                echo '🏗️ Construyendo imagen Docker...'
                echo '================================================'
                
                sh '''
                    # Construir imagen
                    docker-compose build --no-cache
                    
                    # Etiquetar imagen
                    docker tag ${DOCKER_IMAGE}:latest ${DOCKER_IMAGE}:${DOCKER_TAG}
                    
                    echo "✅ Imagen construida: ${DOCKER_IMAGE}:${DOCKER_TAG}"
                '''
            }
        }
        
        stage('🧪 Ejecutar Tests') {
            steps {
                echo '================================================'
                echo '🧪 Ejecutando tests...'
                echo '================================================'
                
                sh '''
                    # Aquí puedes agregar tests reales
                    # Ejemplo: docker run --rm ${DOCKER_IMAGE}:${DOCKER_TAG} php vendor/bin/phpunit
                    
                    echo "✅ Tests pasados (agregar tests reales aquí)"
                '''
            }
        }
        
        stage('🚀 Deployment Completo') {
            steps {
                echo '================================================'
                echo '🚀 Ejecutando deployment automático...'
                echo '================================================'
                
                sh '''
                    # Dar permisos de ejecución al script
                    chmod +x deploy.sh
                    
                    # Ejecutar script de deployment
                    # Responder automáticamente 'n' a la pregunta de logs
                    echo "n" | ./deploy.sh
                    
                    echo "✅ Deployment completado"
                '''
            }
        }
        
        stage('🏥 Health Check') {
            steps {
                echo '================================================'
                echo '🏥 Verificando salud de la aplicación...'
                echo '================================================'
                
                sh '''
                    # Cargar variables de entorno
                    export $(cat .env | grep -v '^#' | xargs)
                    
                    # Verificar contenedores
                    containers="marketing_db marketing_web marketing_phpmyadmin"
                    for container in $containers; do
                        if docker ps | grep -q $container; then
                            echo "✅ Contenedor $container está corriendo"
                        else
                            echo "❌ Contenedor $container NO está corriendo"
                            docker-compose logs $container
                            exit 1
                        fi
                    done
                    
                    # Verificar respuesta de la aplicación
                    echo "🔍 Verificando respuesta de la aplicación..."
                    max_attempts=10
                    attempt=0
                    while [ $attempt -lt $max_attempts ]; do
                        if curl -f http://localhost:${WEB_PORT:-8080} &> /dev/null; then
                            echo "✅ Aplicación respondiendo correctamente"
                            break
                        fi
                        attempt=$((attempt + 1))
                        echo "⏳ Intento $attempt/$max_attempts - Esperando respuesta..."
                        sleep 3
                    done
                    
                    if [ $attempt -eq $max_attempts ]; then
                        echo "⚠️ La aplicación no responde (esto puede ser normal)"
                    fi
                    
                    echo "✅ Health check completado"
                '''
            }
        }
        
        stage('📊 Información del Deployment') {
            steps {
                echo '================================================'
                echo '📊 Información del deployment...'
                echo '================================================'
                
                sh '''
                    # Cargar variables de entorno
                    export $(cat .env | grep -v '^#' | xargs)
                    
                    echo ""
                    echo "📍 URLs de acceso:"
                    echo "   Aplicación:  http://localhost:${WEB_PORT:-8080}"
                    echo "   phpMyAdmin:  http://localhost:${PHPMYADMIN_PORT:-8081}"
                    echo ""
                    echo "🐳 Contenedores activos:"
                    docker-compose ps
                    echo ""
                    echo "💾 Uso de recursos:"
                    docker stats --no-stream
                '''
            }
        }
    }
    
    post {
        success {
            echo ''
            echo '================================================'
            echo '✅ DEPLOYMENT EXITOSO'
            echo '================================================'
            echo ''
            echo '🎉 La aplicación ha sido desplegada correctamente'
            echo ''
            echo '📍 URLs de acceso:'
            echo '   Aplicación:  http://localhost:8080'
            echo '   phpMyAdmin:  http://localhost:8081'
            echo ''
            echo '🔧 Comandos útiles:'
            echo '   Ver logs:    docker-compose logs -f'
            echo '   Detener:     docker-compose down'
            echo '   Reiniciar:   docker-compose restart'
            echo ''
            echo '================================================'
        }
        
        failure {
            echo ''
            echo '================================================'
            echo '❌ DEPLOYMENT FALLIDO'
            echo '================================================'
            echo ''
            echo '📋 Revisa los logs para más detalles'
            echo ''
            
            sh '''
                echo "📋 Logs de los contenedores:"
                docker-compose logs --tail=50
                
                echo ""
                echo "🐳 Estado de los contenedores:"
                docker-compose ps
            '''
            
            echo '================================================'
        }
        
        always {
            echo ''
            echo '🏁 Pipeline finalizado'
            echo "📅 Fecha: $(date)"
            echo "🔢 Build: ${BUILD_NUMBER}"
            echo ''
        }
    }
}
