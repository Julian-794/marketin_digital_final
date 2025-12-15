-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 15-12-2025 a las 03:27:58
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `marketing_automatizado`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `agentes`
--

CREATE TABLE `agentes` (
  `id_agente` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `es_activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `campanias`
--

CREATE TABLE `campanias` (
  `id_campania` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `objetivo_principal` varchar(255) DEFAULT NULL,
  `estado` varchar(50) NOT NULL DEFAULT 'borrador',
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `campanias`
--

INSERT INTO `campanias` (`id_campania`, `id_usuario`, `nombre`, `descripcion`, `objetivo_principal`, `estado`, `fecha_inicio`, `fecha_fin`, `creado_en`, `actualizado_en`) VALUES
(3, 6, 'Brief', 'Producto/Servicio: da', 'da', 'borrador', NULL, NULL, '2025-12-14 20:19:10', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `campania_agente`
--

CREATE TABLE `campania_agente` (
  `id_campania_agente` int(11) NOT NULL,
  `id_campania` int(11) NOT NULL,
  `id_agente` int(11) NOT NULL,
  `orden_ejecucion` int(11) NOT NULL DEFAULT 1,
  `habilitado` tinyint(1) NOT NULL DEFAULT 1,
  `configuracion` text DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ejecuciones_agente`
--

CREATE TABLE `ejecuciones_agente` (
  `id_ejecucion` int(11) NOT NULL,
  `id_campania_agente` int(11) NOT NULL,
  `iniciado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `finalizado_en` datetime DEFAULT NULL,
  `estado` varchar(50) NOT NULL DEFAULT 'pendiente',
  `entrada` text DEFAULT NULL,
  `salida` text DEFAULT NULL,
  `mensaje_error` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entregables`
--

CREATE TABLE `entregables` (
  `id_entregable` int(11) NOT NULL,
  `id_campania` int(11) NOT NULL,
  `titulo` varchar(200) NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `contenido` longtext DEFAULT NULL,
  `ruta_archivo` varchar(300) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` varchar(50) NOT NULL DEFAULT 'usuario',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre_completo`, `email`, `password_hash`, `rol`, `creado_en`) VALUES
(6, 'Carlos', 'joansebas796@gmail.com', '$2y$10$5RywtLUzZ.1aMKpvJTQHxO1L3KKzaNNZqF1n.RglN0vG7/hXEa3C.', 'usuario', '2025-12-14 20:14:24');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `agentes`
--
ALTER TABLE `agentes`
  ADD PRIMARY KEY (`id_agente`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `campanias`
--
ALTER TABLE `campanias`
  ADD PRIMARY KEY (`id_campania`),
  ADD KEY `fk_campanias_usuarios` (`id_usuario`);

--
-- Indices de la tabla `campania_agente`
--
ALTER TABLE `campania_agente`
  ADD PRIMARY KEY (`id_campania_agente`),
  ADD KEY `fk_campania_agente_campanias` (`id_campania`),
  ADD KEY `fk_campania_agente_agentes` (`id_agente`);

--
-- Indices de la tabla `ejecuciones_agente`
--
ALTER TABLE `ejecuciones_agente`
  ADD PRIMARY KEY (`id_ejecucion`),
  ADD KEY `fk_ejecuciones_agente` (`id_campania_agente`);

--
-- Indices de la tabla `entregables`
--
ALTER TABLE `entregables`
  ADD PRIMARY KEY (`id_entregable`),
  ADD KEY `fk_entregables_campania` (`id_campania`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `agentes`
--
ALTER TABLE `agentes`
  MODIFY `id_agente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `campanias`
--
ALTER TABLE `campanias`
  MODIFY `id_campania` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `campania_agente`
--
ALTER TABLE `campania_agente`
  MODIFY `id_campania_agente` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ejecuciones_agente`
--
ALTER TABLE `ejecuciones_agente`
  MODIFY `id_ejecucion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `entregables`
--
ALTER TABLE `entregables`
  MODIFY `id_entregable` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `campanias`
--
ALTER TABLE `campanias`
  ADD CONSTRAINT `fk_campanias_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `campania_agente`
--
ALTER TABLE `campania_agente`
  ADD CONSTRAINT `fk_campania_agente_agentes` FOREIGN KEY (`id_agente`) REFERENCES `agentes` (`id_agente`),
  ADD CONSTRAINT `fk_campania_agente_campanias` FOREIGN KEY (`id_campania`) REFERENCES `campanias` (`id_campania`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ejecuciones_agente`
--
ALTER TABLE `ejecuciones_agente`
  ADD CONSTRAINT `fk_ejecuciones_agente` FOREIGN KEY (`id_campania_agente`) REFERENCES `campania_agente` (`id_campania_agente`) ON DELETE CASCADE;

--
-- Filtros para la tabla `entregables`
--
ALTER TABLE `entregables`
  ADD CONSTRAINT `fk_entregables_campania` FOREIGN KEY (`id_campania`) REFERENCES `campanias` (`id_campania`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
