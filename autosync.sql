-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-03-2026 a las 02:50:21
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `autosync`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_repuesto`
--

CREATE TABLE `categorias_repuesto` (
  `id_categoria` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias_repuesto`
--

INSERT INTO `categorias_repuesto` (`id_categoria`, `nombre`, `descripcion`, `estado`, `created_at`) VALUES
(1, 'Frenos', 'Pastillas, discos, tambores y cables de freno', 1, '2026-02-27 19:52:04'),
(2, 'Motor', 'Filtros, correas, bujías y componentes de motor', 1, '2026-02-27 19:52:04'),
(3, 'Suspensión', 'Amortiguadores, resortes y rótulas', 1, '2026-02-27 19:52:04'),
(4, 'Eléctrico', 'Baterías, alternadores y fusibles', 1, '2026-02-27 19:52:04'),
(5, 'Lubricantes', 'Aceites, grasas y fluidos', 1, '2026-02-27 19:52:04'),
(6, 'Transmisión', 'Embragues, cajas y juntas', 1, '2026-02-27 19:52:04'),
(7, 'Carrocería', 'Espejos, luces y elementos de', 1, '2026-02-27 19:52:04'),
(8, 'General', 'Repuestos varios no clasificados', 1, '2026-02-27 19:52:04'),
(9, 'Monturas', 'Monturas deejejeje', 1, '2026-02-27 20:13:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `vehiculo_id` int(11) NOT NULL,
  `fecha_cita` date NOT NULL,
  `hora_cita` time NOT NULL,
  `tipo_servicio` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` enum('pendiente','confirmada','en_proceso','completada','cancelada') DEFAULT 'pendiente',
  `usuario_asignado` int(11) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id`, `cliente_id`, `vehiculo_id`, `fecha_cita`, `hora_cita`, `tipo_servicio`, `descripcion`, `estado`, `usuario_asignado`, `notas`, `created_at`, `updated_at`) VALUES
(2, 2, 6, '2026-03-05', '17:00:00', 'Mantenimienot de sjsjjs', 'dDNFJNMJNFJKNFJ', 'pendiente', NULL, NULL, '2026-02-28 23:11:16', '2026-02-28 23:11:16'),
(3, 2, 6, '2026-02-28', '20:00:00', 'mennfeu', 'mfenqjingfnfgnen', 'pendiente', NULL, NULL, '2026-02-28 23:24:03', '2026-02-28 23:24:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) NOT NULL,
  `direccion` text DEFAULT NULL,
  `ciudad` varchar(50) DEFAULT NULL,
  `tipo_documento` enum('CC','CE','NIT','PASAPORTE') DEFAULT 'CC',
  `numero_documento` varchar(20) NOT NULL,
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `nombre`, `apellido`, `email`, `telefono`, `direccion`, `ciudad`, `tipo_documento`, `numero_documento`, `estado`, `created_at`, `updated_at`) VALUES
(2, 'carlos', '', 'carlos1@gmail.com', '3224512584', NULL, NULL, 'CC', '000000000', 'activo', '2026-02-24 18:16:05', '2026-02-24 18:16:05'),
(4, 'alex', 'juarez', 'juju@autosync.com', '4533523535', 'cl  121', 'chia', 'CC', '144111', 'activo', '2026-02-28 22:26:32', '2026-02-28 22:26:32');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `usuario_email` varchar(255) DEFAULT NULL,
  `rol` varchar(50) DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `detalle` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `fecha` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `logs`
--

INSERT INTO `logs` (`id`, `usuario_id`, `usuario_email`, `rol`, `accion`, `detalle`, `ip`, `fecha`) VALUES
(1, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 14:25:35'),
(2, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 18:39:55'),
(3, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 19:23:42'),
(4, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 19:32:09'),
(5, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 19:36:01'),
(6, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 19:44:40'),
(7, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 19:49:03'),
(8, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_USUARIO', 'Usuario eliminado: 3204258100j@gmail.com (id: 6, rol: cliente)', '::1', '2026-02-20 19:50:22'),
(9, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 19:50:22'),
(10, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_USUARIO', 'Usuario eliminado: carlos2@gmail.com (id: 7, rol: cliente)', '::1', '2026-02-20 19:50:45'),
(11, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 19:50:45'),
(12, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_USUARIO', 'Usuario eliminado: rodriAdmin@autosync.com (id: 5, rol: cliente)', '::1', '2026-02-20 19:50:48'),
(13, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 19:50:48'),
(14, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 20:41:46'),
(15, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 20:41:48'),
(16, 1, 'admin@autosync.com', 'admin', 'CREAR_USUARIO', 'Usuario creado: julian@autosync.com (rol: mecanico, id: 9)', '::1', '2026-02-20 20:42:20'),
(17, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 20:42:20'),
(18, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_USUARIO', 'Usuario eliminado: julian@autosync.com (id: 9, rol: mecanico)', '::1', '2026-02-20 20:42:25'),
(19, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 20:42:25'),
(20, 1, 'admin@autosync.com', 'admin', 'CREAR_USUARIO', 'Usuario creado: juaco@autosync.com (rol: mecanico, id: 10)', '::1', '2026-02-20 20:42:47'),
(21, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-20 20:42:47'),
(22, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 20:43:33'),
(23, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 20:47:26'),
(24, 2, 'mecanico@autosync.com', 'mecanico', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 20:47:44'),
(25, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 20:56:37'),
(26, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 21:01:36'),
(27, NULL, 'mecanico@autosync.com', 'desconocido', 'LOGIN_FALLIDO', 'Intento de acceso con credenciales incorrectas', '::1', '2026-02-20 21:05:54'),
(28, 2, 'mecanico@autosync.com', 'mecanico', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-20 21:05:59'),
(29, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 12:45:19'),
(30, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:45:24'),
(31, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:50:04'),
(32, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:50:08'),
(33, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:50:10'),
(34, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:51:03'),
(35, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 12:51:50'),
(36, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:51:53'),
(37, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:51:59'),
(38, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:52:21'),
(39, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:53:14'),
(40, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:53:36'),
(41, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_USUARIO', 'Usuario eliminado: juaco@autosync.com (id: 10, rol: mecanico)', '::1', '2026-02-24 12:54:03'),
(42, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:54:03'),
(43, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_USUARIO', 'Usuario eliminado: HHX@GMAIL.COM (id: 8, rol: cliente)', '::1', '2026-02-24 12:54:06'),
(44, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 12:54:06'),
(45, 1, 'admin@autosync.com', 'admin', 'CREAR_VEHICULO', 'Vehículo registrado: placa=abc123, cliente_id=1 (id: 3)', '::1', '2026-02-24 13:10:03'),
(46, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-24 13:10:03'),
(47, 1, 'admin@autosync.com', 'admin', 'ACTUALIZAR_VEHICULO', 'Vehículo id=3 actualizado (placa: ABC123)', '::1', '2026-02-24 13:10:11'),
(48, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-24 13:10:11'),
(49, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_VEHICULO', 'Vehículo eliminado: placa=ABC123 (id: 3)', '::1', '2026-02-24 13:10:20'),
(50, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-24 13:10:20'),
(51, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 13:10:29'),
(52, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 13:12:06'),
(53, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 13:12:24'),
(54, 11, 'carlos1@gmail.com', 'cliente', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 13:16:22'),
(55, NULL, 'admin@autosync.com', 'desconocido', 'LOGIN_FALLIDO', 'Intento de acceso con credenciales incorrectas', '::1', '2026-02-24 13:16:38'),
(56, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 13:16:39'),
(57, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 13:16:42'),
(58, 1, 'admin@autosync.com', 'admin', 'CREAR_VEHICULO', 'Vehículo registrado: placa=abc123, cliente_id=2 (id: 5)', '::1', '2026-02-24 13:18:02'),
(59, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-24 13:18:02'),
(60, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 14:40:09'),
(61, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 14:40:12'),
(62, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 14:40:30'),
(63, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 15:18:17'),
(64, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:18:22'),
(65, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:21:04'),
(66, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:22:01'),
(67, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:22:48'),
(68, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:32:21'),
(69, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 15:46:53'),
(70, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:46:58'),
(71, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 15:52:09'),
(72, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 16:00:14'),
(73, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 16:00:15'),
(74, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 16:24:34'),
(75, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 16:24:38'),
(76, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 16:26:59'),
(77, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 16:27:39'),
(78, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-24 17:05:24'),
(79, 1, 'admin@autosync.com', 'admin', 'CREAR_CLIENTE', 'Cliente creado: alex juarez, doc: 144111 (id: 3)', '::1', '2026-02-24 17:10:00'),
(80, 1, 'admin@autosync.com', 'admin', 'LECTURA_CLIENTES', 'Listado completo de clientes consultado', '::1', '2026-02-24 17:10:00'),
(81, 1, 'admin@autosync.com', 'admin', 'ACTUALIZAR_CLIENTE', 'Cliente id=3 actualizado por admin', '::1', '2026-02-24 17:10:15'),
(82, 1, 'admin@autosync.com', 'admin', 'LECTURA_CLIENTES', 'Listado completo de clientes consultado', '::1', '2026-02-24 17:10:15'),
(83, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_CLIENTE', 'Cliente eliminado: alex juarez (id: 3)', '::1', '2026-02-24 17:10:22'),
(84, 1, 'admin@autosync.com', 'admin', 'LECTURA_CLIENTES', 'Listado completo de clientes consultado', '::1', '2026-02-24 17:10:22'),
(85, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_CLIENTE', 'Cliente eliminado: Juan Pérez (id: 1)', '::1', '2026-02-24 17:10:33'),
(86, 1, 'admin@autosync.com', 'admin', 'LECTURA_CLIENTES', 'Listado completo de clientes consultado', '::1', '2026-02-24 17:10:33'),
(87, 1, 'admin@autosync.com', 'admin', 'CREAR_VEHICULO', 'Vehículo registrado: placa=cbc123, cliente_id=2 (id: 6)', '::1', '2026-02-24 17:11:15'),
(88, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-24 17:11:15'),
(89, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_VEHICULO', 'Vehículo eliminado: placa=ABC123 (id: 5)', '::1', '2026-02-24 17:11:19'),
(90, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-24 17:11:19'),
(91, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-24 17:19:01'),
(92, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-27 14:44:13'),
(93, 2, 'mecanico@autosync.com', 'mecanico', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-27 15:20:54'),
(94, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-27 15:21:47'),
(95, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-27 15:46:14'),
(96, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 15:55:03'),
(97, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 15:55:06'),
(98, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 15:55:09'),
(99, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 15:55:22'),
(100, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 15:56:08'),
(101, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 16:01:55'),
(102, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 16:12:07'),
(103, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 16:17:14'),
(104, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 16:19:42'),
(105, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 17:14:43'),
(106, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 17:15:47'),
(107, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 17:16:02'),
(108, 2, 'mecanico@autosync.com', 'mecanico', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 17:19:21'),
(109, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 17:25:29'),
(110, 1, 'admin@autosync.com', 'admin', 'CREAR_CLIENTE', 'Cliente creado: alex juarez, doc: 144111 (id: 4)', '::1', '2026-02-28 17:26:32'),
(111, 1, 'admin@autosync.com', 'admin', 'LECTURA_CLIENTES', 'Listado completo de clientes consultado', '::1', '2026-02-28 17:26:32'),
(112, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 17:51:45'),
(113, 1, 'admin@autosync.com', 'admin', 'CREAR_VEHICULO', 'Vehículo registrado: placa=ABC123, cliente_id=4 (id: 7)', '::1', '2026-02-28 17:52:17'),
(114, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 17:52:17'),
(115, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:03:38'),
(116, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:03:48'),
(117, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 18:04:01'),
(118, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:04:03'),
(119, 1, 'admin@autosync.com', 'admin', 'ELIMINAR_VEHICULO', 'Vehículo eliminado: placa=ABC123 (id: 7)', '::1', '2026-02-28 18:04:09'),
(120, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:04:09'),
(121, 1, 'admin@autosync.com', 'admin', 'ACTUALIZAR_VEHICULO', 'Vehículo id=6 actualizado (placa: CBC123)', '::1', '2026-02-28 18:04:14'),
(122, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:04:14'),
(123, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:04:19'),
(124, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:10:28'),
(125, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Vehículos de cliente_id=2 consultados', '::1', '2026-02-28 18:10:38'),
(126, 1, 'admin@autosync.com', 'admin', 'CREAR_CITA', 'Cita creada: cliente_id=2, vehiculo_id=6, fecha=2026-03-05 (id: 2)', '::1', '2026-02-28 18:11:16'),
(127, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:11:16'),
(128, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:11:20'),
(129, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 18:11:31'),
(130, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:11:34'),
(131, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:13:36'),
(132, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:13:38'),
(133, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:13:40'),
(134, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:13:57'),
(135, 1, 'admin@autosync.com', 'admin', 'LOGIN', 'Inicio de sesión exitoso', '::1', '2026-02-28 18:14:17'),
(136, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:14:20'),
(137, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:14:22'),
(138, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:14:23'),
(139, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:14:25'),
(140, 1, 'admin@autosync.com', 'admin', 'CREAR_USUARIO', 'Usuario creado: diegosfera2003@gmai.com (rol: cliente, id: 12)', '::1', '2026-02-28 18:15:17'),
(141, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:15:17'),
(142, 1, 'admin@autosync.com', 'admin', 'ACTUALIZAR_USUARIO', 'Usuario id=12 actualizado (rol: mecanico, estado: activo)', '::1', '2026-02-28 18:15:24'),
(143, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:15:24'),
(144, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:16:00'),
(145, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:16:04'),
(146, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:22:01'),
(147, 1, 'admin@autosync.com', 'admin', 'LECTURA_ORDENES', 'Listado completo de órdenes consultado', '::1', '2026-02-28 18:22:04'),
(148, 1, 'admin@autosync.com', 'admin', 'LECTURA_ORDENES', 'Listado completo de órdenes consultado', '::1', '2026-02-28 18:22:50'),
(149, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Listado completo de vehículos consultado', '::1', '2026-02-28 18:22:54'),
(150, 1, 'admin@autosync.com', 'admin', 'LECTURA_USUARIOS', 'Listado completo de usuarios consultado', '::1', '2026-02-28 18:22:56'),
(151, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:23:24'),
(152, 1, 'admin@autosync.com', 'admin', 'LECTURA_VEHICULOS', 'Vehículos de cliente_id=2 consultados', '::1', '2026-02-28 18:23:37'),
(153, 1, 'admin@autosync.com', 'admin', 'CREAR_CITA', 'Cita creada: cliente_id=2, vehiculo_id=6, fecha=2026-02-28 (id: 3)', '::1', '2026-02-28 18:24:03'),
(154, 1, 'admin@autosync.com', 'admin', 'LECTURA_CITAS', 'Listado de citas consultado', '::1', '2026-02-28 18:24:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_inventario`
--

CREATE TABLE `movimientos_inventario` (
  `id_movimiento` int(11) NOT NULL,
  `id_repuesto` int(11) NOT NULL,
  `tipo` enum('entrada','salida','ajuste') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `stock_anterior` int(11) NOT NULL,
  `stock_nuevo` int(11) NOT NULL,
  `referencia` varchar(100) DEFAULT NULL,
  `motivo` text DEFAULT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movimientos_inventario`
--

INSERT INTO `movimientos_inventario` (`id_movimiento`, `id_repuesto`, `tipo`, `cantidad`, `stock_anterior`, `stock_nuevo`, `referencia`, `motivo`, `id_usuario`, `created_at`) VALUES
(1, 1, 'entrada', 10, 0, 10, NULL, 'Stock inicial al crear repuesto', 1, '2026-02-27 20:23:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenes_trabajo`
--

CREATE TABLE `ordenes_trabajo` (
  `id` int(11) NOT NULL,
  `numero_orden` varchar(20) NOT NULL,
  `cita_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) NOT NULL,
  `vehiculo_id` int(11) NOT NULL,
  `fecha_ingreso` datetime NOT NULL,
  `fecha_estimada_salida` datetime DEFAULT NULL,
  `fecha_salida` datetime DEFAULT NULL,
  `kilometraje_ingreso` int(11) DEFAULT NULL,
  `diagnostico` text DEFAULT NULL,
  `trabajos_realizar` text NOT NULL,
  `mecanico_asignado` int(11) DEFAULT NULL,
  `estado` enum('pendiente','en_proceso','esperando_repuestos','completada','entregada','cancelada') DEFAULT 'pendiente',
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `descuento` decimal(10,2) DEFAULT 0.00,
  `impuestos` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ordenes_trabajo`
--

INSERT INTO `ordenes_trabajo` (`id`, `numero_orden`, `cita_id`, `cliente_id`, `vehiculo_id`, `fecha_ingreso`, `fecha_estimada_salida`, `fecha_salida`, `kilometraje_ingreso`, `diagnostico`, `trabajos_realizar`, `mecanico_asignado`, `estado`, `subtotal`, `descuento`, `impuestos`, `total`, `created_at`, `updated_at`) VALUES
(1, 'ORD-TEST-0001', NULL, 2, 6, '2025-10-01 08:00:00', '2025-10-02 17:00:00', '2025-10-02 16:30:00', 45000, 'Motor con aceite vencido', 'Cambio de aceite y filtro', 2, 'entregada', 80000.00, 0.00, 15200.00, 95200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(2, 'ORD-TEST-0002', NULL, 2, 6, '2025-10-03 09:00:00', '2025-10-04 17:00:00', '2025-10-04 15:00:00', 45200, 'Pastillas desgastadas al 20%', 'Revisión de frenos delanteros', 2, 'entregada', 150000.00, 10000.00, 26600.00, 166600.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(3, 'ORD-TEST-0003', NULL, 2, 6, '2025-10-05 10:00:00', '2025-10-06 17:00:00', '2025-10-06 14:00:00', 45500, 'Correa con grietas visibles', 'Cambio de correa de distribución', 2, 'entregada', 320000.00, 0.00, 60800.00, 380800.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(4, 'ORD-TEST-0004', NULL, 2, 6, '2025-10-07 08:30:00', '2025-10-08 17:00:00', NULL, 45800, 'Vibración en volante a 80km/h', 'Alineación y balanceo', 2, 'completada', 90000.00, 5000.00, 16150.00, 101150.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(5, 'ORD-TEST-0005', NULL, 2, 6, '2025-10-09 11:00:00', '2025-10-10 17:00:00', NULL, 46100, 'Batería sin carga', 'Cambio de batería', 2, 'completada', 250000.00, 0.00, 47500.00, 297500.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(6, 'ORD-TEST-0006', NULL, 2, 6, '2025-10-11 09:30:00', '2025-10-12 17:00:00', '2025-10-12 16:00:00', 46300, 'Luces intermitentes fallan', 'Revisión sistema eléctrico', 2, 'entregada', 120000.00, 0.00, 22800.00, 142800.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(7, 'ORD-TEST-0007', NULL, 2, 6, '2025-10-13 08:00:00', '2025-10-14 17:00:00', '2025-10-13 17:30:00', 46500, 'Motor con dificultad al arrancar', 'Cambio de bujías', 2, 'entregada', 110000.00, 0.00, 20900.00, 130900.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(8, 'ORD-TEST-0008', NULL, 2, 6, '2025-10-15 10:00:00', '2025-10-16 17:00:00', NULL, 46800, 'Ruido al pasar por huecos', 'Revisión suspensión delantera', 2, 'en_proceso', 200000.00, 20000.00, 34200.00, 214200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(9, 'ORD-TEST-0009', NULL, 2, 6, '2025-10-17 09:00:00', '2025-10-18 17:00:00', NULL, 47000, 'Amortiguadores con fuga de aceite', 'Cambio de amortiguadores traseros', 2, 'esperando_repuestos', 380000.00, 0.00, 72200.00, 452200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(10, 'ORD-TEST-0010', NULL, 2, 6, '2025-10-19 08:30:00', '2025-10-20 17:00:00', '2025-10-20 15:00:00', 47200, 'Revisión general del vehículo', 'Mantenimiento 50.000 km', 2, 'entregada', 450000.00, 30000.00, 79800.00, 499800.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(11, 'ORD-TEST-0011', NULL, 2, 6, '2025-10-21 10:30:00', '2025-10-22 17:00:00', '2025-10-22 16:30:00', 47400, 'Líquido con humedad elevada', 'Cambio de líquido de frenos', 2, 'entregada', 75000.00, 0.00, 14250.00, 89250.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(12, 'ORD-TEST-0012', NULL, 2, 6, '2025-10-23 09:00:00', '2025-10-24 17:00:00', NULL, 47600, 'Pedal de embrague duro', 'Revisión de embrague', 2, 'completada', 280000.00, 0.00, 53200.00, 333200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(13, 'ORD-TEST-0013', NULL, 2, 6, '2025-10-25 08:00:00', '2025-10-26 17:00:00', '2025-10-26 14:00:00', 47900, 'Filtro muy sucio', 'Cambio de filtro de aire', 2, 'entregada', 55000.00, 0.00, 10450.00, 65450.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(14, 'ORD-TEST-0014', NULL, 2, 6, '2025-10-27 11:00:00', '2025-10-28 17:00:00', NULL, 48100, 'Luz de check engine encendida', 'Diagnóstico electrónico general', 2, 'en_proceso', 100000.00, 0.00, 19000.00, 119000.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(15, 'ORD-TEST-0015', NULL, 2, 6, '2025-10-29 09:30:00', '2025-10-30 17:00:00', '2025-10-30 16:00:00', 48300, 'Motor se calienta en tráfico', 'Cambio de termostato', 2, 'entregada', 180000.00, 15000.00, 31350.00, 196350.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(16, 'ORD-TEST-0016', NULL, 2, 6, '2025-11-01 08:00:00', '2025-11-02 17:00:00', '2025-11-02 15:30:00', 48500, 'Volante con juego excesivo', 'Revisión de dirección hidráulica', 2, 'entregada', 160000.00, 0.00, 30400.00, 190400.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(17, 'ORD-TEST-0017', NULL, 2, 6, '2025-11-03 10:00:00', '2025-11-04 17:00:00', NULL, 48700, 'Mangueras agrietadas', 'Cambio de mangueras de radiador', 2, 'completada', 130000.00, 0.00, 24700.00, 154700.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(18, 'ORD-TEST-0018', NULL, 2, 6, '2025-11-05 09:00:00', '2025-11-06 17:00:00', '2025-11-06 16:00:00', 49000, 'Pintura opaca con rayones leves', 'Pulida y encerada carrocería', 2, 'entregada', 200000.00, 20000.00, 34200.00, 214200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(19, 'ORD-TEST-0019', NULL, 2, 6, '2025-11-07 08:30:00', '2025-11-08 17:00:00', NULL, 49200, 'Freno trasero con ruido metálico', 'Cambio de pastillas traseras', 2, 'esperando_repuestos', 140000.00, 0.00, 26600.00, 166600.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(20, 'ORD-TEST-0020', NULL, 2, 6, '2025-11-09 10:00:00', '2025-11-10 17:00:00', '2025-11-10 14:30:00', 49400, 'Cambios bruscos entre marchas', 'Revisión de transmisión automática', 2, 'entregada', 350000.00, 0.00, 66500.00, 416500.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(21, 'ORD-TEST-0021', NULL, 2, 6, '2025-11-11 09:00:00', '2025-11-12 17:00:00', '2025-11-12 16:00:00', 49600, 'Aceite de transmisión vencido', 'Cambio de aceite de caja', 2, 'entregada', 95000.00, 0.00, 18050.00, 113050.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(22, 'ORD-TEST-0022', NULL, 2, 6, '2025-11-13 08:00:00', '2025-11-14 17:00:00', NULL, 49800, 'Escape con fugas en uniones', 'Reparación de escape', 2, 'en_proceso', 220000.00, 0.00, 41800.00, 261800.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(23, 'ORD-TEST-0023', NULL, 2, 6, '2025-11-15 10:30:00', '2025-11-16 17:00:00', '2025-11-16 15:00:00', 50000, 'Discos con desgaste irregular', 'Cambio de discos delanteros', 2, 'entregada', 420000.00, 40000.00, 72200.00, 452200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(24, 'ORD-TEST-0024', NULL, 2, 6, '2025-11-17 09:30:00', '2025-11-18 17:00:00', NULL, 50200, 'Consumo de gasolina elevado', 'Revisión de sensores de oxígeno', 2, 'completada', 175000.00, 0.00, 33250.00, 208250.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(25, 'ORD-TEST-0025', NULL, 2, 6, '2025-11-19 08:00:00', '2025-11-20 17:00:00', '2025-11-20 16:30:00', 50400, 'Goteo en bomba de agua', 'Cambio de bomba de agua', 2, 'entregada', 290000.00, 0.00, 55100.00, 345100.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(26, 'ORD-TEST-0026', NULL, 2, 6, '2025-11-21 10:00:00', '2025-11-22 17:00:00', '2025-11-22 14:00:00', 50600, 'AC no enfría', 'Revisión AC - carga de refrigerante', 2, 'entregada', 310000.00, 25000.00, 54150.00, 339150.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(27, 'ORD-TEST-0027', NULL, 2, 6, '2025-11-23 09:00:00', '2025-11-24 17:00:00', NULL, 50800, 'Batería no carga en marcha', 'Cambio de alternador', 2, 'esperando_repuestos', 480000.00, 0.00, 91200.00, 571200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(28, 'ORD-TEST-0028', NULL, 2, 6, '2025-11-25 08:30:00', '2025-11-26 17:00:00', '2025-11-26 15:30:00', 51000, 'Motor con consumo de aceite', 'Ajuste de motor', 2, 'entregada', 260000.00, 0.00, 49400.00, 309400.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(29, 'ORD-TEST-0029', NULL, 2, 6, '2025-11-27 10:00:00', '2025-11-28 17:00:00', NULL, 51200, 'Traqueo en curvas', 'Cambio de rótulas delanteras', 2, 'completada', 320000.00, 30000.00, 54340.00, 340740.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(30, 'ORD-TEST-0030', NULL, 2, 6, '2025-11-29 09:00:00', '2025-11-30 17:00:00', '2025-11-30 16:00:00', 51400, 'Freno de mano no sostiene', 'Revisión freno de mano', 2, 'entregada', 85000.00, 0.00, 16150.00, 101150.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(31, 'ORD-TEST-0031', NULL, 2, 6, '2025-12-01 08:00:00', '2025-12-02 17:00:00', '2025-12-02 15:00:00', 51600, 'Motor falla en aceleración', 'Cambio de filtro combustible', 2, 'entregada', 70000.00, 0.00, 13300.00, 83300.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(32, 'ORD-TEST-0032', NULL, 2, 6, '2025-12-03 10:00:00', '2025-12-04 17:00:00', NULL, 51800, 'Motor con temblor en ralentí', 'Revisión de inyectores', 2, 'en_proceso', 400000.00, 0.00, 76000.00, 476000.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(33, 'ORD-TEST-0033', NULL, 2, 6, '2025-12-05 09:30:00', '2025-12-06 17:00:00', '2025-12-06 14:30:00', 52000, 'Cauchos con desgaste interior', 'Cambio de cauchos delanteros', 2, 'entregada', 560000.00, 50000.00, 96900.00, 606900.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(34, 'ORD-TEST-0034', NULL, 2, 6, '2025-12-07 08:30:00', '2025-12-08 17:00:00', NULL, 52200, 'Dificultad para meter 3a marcha', 'Revisión de caja de cambios manual', 2, 'completada', 230000.00, 0.00, 43700.00, 273700.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(35, 'ORD-TEST-0035', NULL, 2, 6, '2025-12-09 10:30:00', '2025-12-10 17:00:00', '2025-12-10 16:00:00', 52400, 'Refrigerante con suciedad', 'Cambio de líquido refrigerante', 2, 'entregada', 100000.00, 0.00, 19000.00, 119000.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(36, 'ORD-TEST-0036', NULL, 2, 6, '2025-12-11 09:00:00', '2025-12-12 17:00:00', NULL, 52600, 'Vidrio conductor no sube', 'Reparación de vidrio eléctrico', 2, 'esperando_repuestos', 195000.00, 0.00, 37050.00, 232050.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(37, 'ORD-TEST-0037', NULL, 2, 6, '2025-12-13 08:00:00', '2025-12-14 17:00:00', '2025-12-14 15:30:00', 52800, 'Motor apaga en marcha', 'Cambio de bomba de combustible', 2, 'entregada', 340000.00, 0.00, 64600.00, 404600.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(38, 'ORD-TEST-0038', NULL, 2, 6, '2025-12-15 10:00:00', '2025-12-16 17:00:00', NULL, 53000, 'Luz de ABS encendida', 'Revisión de frenos ABS', 2, 'en_proceso', 270000.00, 20000.00, 47500.00, 297500.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(39, 'ORD-TEST-0039', NULL, 2, 6, '2025-12-17 09:30:00', '2025-12-18 17:00:00', '2025-12-18 14:00:00', 53200, 'Temperatura irregular en dashboard', 'Cambio de sensor de temperatura', 2, 'entregada', 145000.00, 0.00, 27550.00, 172550.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(40, 'ORD-TEST-0040', NULL, 2, 6, '2025-12-19 08:00:00', '2025-12-20 17:00:00', NULL, 53400, 'Revisión completa programada', 'Mantenimiento 60.000 km', 2, 'completada', 520000.00, 50000.00, 89300.00, 559300.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(41, 'ORD-TEST-0041', NULL, 2, 6, '2025-12-21 10:00:00', '2025-12-22 17:00:00', '2025-12-22 16:30:00', 53600, 'Suspensión muy blanda', 'Cambio de amortiguadores delanteros', 2, 'entregada', 460000.00, 0.00, 87400.00, 547400.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(42, 'ORD-TEST-0042', NULL, 2, 6, '2025-12-23 09:00:00', '2025-12-24 17:00:00', NULL, 53800, 'Ruido en curvas lentas', 'Revisión de diferencial', 2, 'pendiente', 380000.00, 0.00, 72200.00, 452200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(43, 'ORD-TEST-0043', NULL, 2, 6, '2025-12-25 08:30:00', '2025-12-26 17:00:00', NULL, 54000, 'Correa con chirriido', 'Cambio de correa serpentina', 2, 'pendiente', 125000.00, 0.00, 23750.00, 148750.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(44, 'ORD-TEST-0044', NULL, 2, 6, '2025-12-27 10:30:00', '2025-12-28 17:00:00', NULL, 54200, 'Voltaje bajo en batería', 'Revisión de sistema de carga', 2, 'pendiente', 160000.00, 15000.00, 27550.00, 172550.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(45, 'ORD-TEST-0045', NULL, 2, 6, '2025-12-29 09:00:00', '2025-12-30 17:00:00', NULL, 54400, 'Motor pierde compresión', 'Cambio de culata', 2, 'esperando_repuestos', 1200000.00, 0.00, 228000.00, 1428000.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(46, 'ORD-TEST-0046', NULL, 2, 6, '2026-01-02 08:00:00', '2026-01-03 17:00:00', '2026-01-03 15:00:00', 54600, 'Seguimiento tras cambio culata', 'Revisión post-reparación culata', 2, 'entregada', 80000.00, 0.00, 15200.00, 95200.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(47, 'ORD-TEST-0047', NULL, 2, 6, '2026-01-05 10:00:00', '2026-01-06 17:00:00', NULL, 54800, 'Fuga de aceite por juntas', 'Cambio de juntas de motor', 2, 'en_proceso', 310000.00, 0.00, 58900.00, 368900.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(48, 'ORD-TEST-0048', NULL, 2, 6, '2026-01-07 09:00:00', '2026-01-08 17:00:00', '2026-01-08 16:00:00', 55000, 'Preparación viaje largo', 'Revisión general pre-viaje', 2, 'entregada', 200000.00, 0.00, 38000.00, 238000.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(49, 'ORD-TEST-0049', NULL, 2, 6, '2026-01-10 08:30:00', '2026-01-11 17:00:00', NULL, 55200, 'Cauchos con desgaste uniforme', 'Cambio de cauchos traseros', 2, 'completada', 480000.00, 40000.00, 83600.00, 523600.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05'),
(50, 'ORD-TEST-0050', NULL, 2, 6, '2026-01-12 10:00:00', '2026-01-13 17:00:00', NULL, 55400, 'Revisión anual programada', 'Diagnóstico completo sistema', 2, 'pendiente', 350000.00, 0.00, 66500.00, 416500.00, '2026-02-27 20:59:05', '2026-02-27 20:59:05');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `orden_repuestos`
--

CREATE TABLE `orden_repuestos` (
  `id_orden_repuesto` int(11) NOT NULL,
  `id_orden` int(11) NOT NULL,
  `id_repuesto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(10,2) GENERATED ALWAYS AS (`cantidad` * `precio_unitario`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Disparadores `orden_repuestos`
--
DELIMITER $$
CREATE TRIGGER `trg_stock_reposicion` AFTER DELETE ON `orden_repuestos` FOR EACH ROW BEGIN
  DECLARE v_anterior INT;
  SELECT stock_actual INTO v_anterior FROM repuestos WHERE id_repuesto = OLD.id_repuesto;

  UPDATE repuestos
    SET stock_actual = stock_actual + OLD.cantidad,
        fecha_actualizacion = NOW()
  WHERE id_repuesto = OLD.id_repuesto;

  INSERT INTO movimientos_inventario
    (id_repuesto, tipo, cantidad, stock_anterior, stock_nuevo, referencia, motivo)
  VALUES
    (OLD.id_repuesto, 'entrada', OLD.cantidad,
     v_anterior, v_anterior + OLD.cantidad,
     CONCAT('Orden #', OLD.id_orden),
     'Reposición al quitar repuesto de orden');
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_stock_salida` AFTER INSERT ON `orden_repuestos` FOR EACH ROW BEGIN
  DECLARE v_anterior INT;
  SELECT stock_actual INTO v_anterior FROM repuestos WHERE id_repuesto = NEW.id_repuesto;

  UPDATE repuestos
    SET stock_actual = stock_actual - NEW.cantidad,
        fecha_actualizacion = NOW()
  WHERE id_repuesto = NEW.id_repuesto;

  INSERT INTO movimientos_inventario
    (id_repuesto, tipo, cantidad, stock_anterior, stock_nuevo, referencia, motivo)
  VALUES
    (NEW.id_repuesto, 'salida', NEW.cantidad,
     v_anterior, v_anterior - NEW.cantidad,
     CONCAT('Orden #', NEW.id_orden),
     'Uso automático en orden de trabajo');
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `repuestos`
--

CREATE TABLE `repuestos` (
  `id_repuesto` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `marca` varchar(80) DEFAULT NULL,
  `unidad_medida` varchar(20) NOT NULL DEFAULT 'pieza',
  `precio_costo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_venta` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_actual` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` int(11) NOT NULL DEFAULT 5,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `repuestos`
--

INSERT INTO `repuestos` (`id_repuesto`, `id_categoria`, `codigo`, `nombre`, `descripcion`, `marca`, `unidad_medida`, `precio_costo`, `precio_venta`, `stock_actual`, `stock_minimo`, `estado`, `fecha_creacion`, `fecha_actualizacion`) VALUES
(1, 1, 'FIL ACE 9001', 'ZIPS', 'Zaaaaa', 'ZIP', 'par', 90000.00, 80000.00, 10, 5, 0, '2026-02-27 20:23:34', '2026-02-28 22:29:19');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','mecanico','cliente') NOT NULL DEFAULT 'cliente',
  `estado` enum('activo','inactivo','suspendido') NOT NULL DEFAULT 'activo',
  `telefono` varchar(20) DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password`, `rol`, `estado`, `telefono`, `foto_perfil`, `ultimo_acceso`, `created_at`, `updated_at`) VALUES
(1, 'Administrador', 'admin@autosync.com', '$2y$10$CJbBEjblj5qYX.ttwHhYIuxGlPaZNRa6muBhTOwz.Q/DeHVwgpaLG', 'admin', 'activo', NULL, NULL, '2026-02-28 18:14:17', '2026-02-16 23:50:12', '2026-02-28 23:14:17'),
(2, 'Juan Pérez', 'mecanico@autosync.com', '$2y$10$phdwegSgGWj/UTX1U3aodOuVsL3Xx/r2lmII.7Qpx2bmf2Y8l7GEO', 'mecanico', 'activo', NULL, NULL, '2026-02-28 17:19:21', '2026-02-16 23:50:12', '2026-02-28 22:19:21'),
(3, 'Carlos Rodriguez', 'Cliente@autosync.com', '$2y$10$FoCE9GB6ALUZPZNIdlKILu8zuSiP5VCJKRGpyi81leO/5V7l29eGW', 'cliente', 'activo', NULL, NULL, NULL, '2026-02-16 23:50:12', '2026-02-17 00:21:22'),
(4, 'juli', 'juli@gmail.com', '$2y$10$eTGagOp6j/viCAbiCr1TjeGuJuI.wrXqryONe/TBaaqAuyWmmvon.', 'cliente', 'activo', NULL, NULL, NULL, '2026-02-17 00:13:01', '2026-02-20 01:54:34'),
(11, 'carlos', 'carlos1@gmail.com', '$2y$10$hqI0nkDgCnomf91iAjKVFurnKzcg7jdjWy1Zrgde/XCy8gLvXZVGm', 'cliente', 'activo', '3224512584', NULL, '2026-02-24 13:16:22', '2026-02-24 18:16:05', '2026-02-24 18:16:22'),
(12, 'diego', 'diegosfera2003@gmai.com', '$2y$10$293iBz0b7BQqsQmHfUFiIOP66aitFNof8WWK21Inmv61Qg.P4FxcC', 'mecanico', 'activo', '3224812825', NULL, NULL, '2026-02-28 23:15:17', '2026-02-28 23:15:24');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculos`
--

CREATE TABLE `vehiculos` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `placa` varchar(10) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `modelo` varchar(50) NOT NULL,
  `anio` year(4) NOT NULL,
  `color` varchar(30) DEFAULT NULL,
  `kilometraje` int(11) DEFAULT NULL,
  `tipo` enum('sedan','suv','pickup','van','moto','otro') DEFAULT 'sedan',
  `estado` enum('activo','inactivo') DEFAULT 'activo',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `vehiculos`
--

INSERT INTO `vehiculos` (`id`, `cliente_id`, `placa`, `marca`, `modelo`, `anio`, `color`, `kilometraje`, `tipo`, `estado`, `created_at`, `updated_at`) VALUES
(6, 2, 'CBC123', 'toyota', 'Corola', '2016', 'Negro', 45000, 'pickup', 'inactivo', '2026-02-24 22:11:15', '2026-02-28 23:04:14');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categorias_repuesto`
--
ALTER TABLE `categorias_repuesto`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `uk_nombre` (`nombre`);

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `vehiculo_id` (`vehiculo_id`),
  ADD KEY `usuario_asignado` (`usuario_asignado`),
  ADD KEY `idx_fecha` (`fecha_cita`),
  ADD KEY `idx_estado` (`estado`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_documento` (`numero_documento`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_documento` (`numero_documento`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_telefono` (`telefono`);

--
-- Indices de la tabla `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD PRIMARY KEY (`id_movimiento`),
  ADD KEY `fk_mov_repuesto` (`id_repuesto`),
  ADD KEY `fk_mov_usuario` (`id_usuario`),
  ADD KEY `idx_tipo` (`tipo`),
  ADD KEY `idx_fecha` (`created_at`);

--
-- Indices de la tabla `ordenes_trabajo`
--
ALTER TABLE `ordenes_trabajo`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_orden` (`numero_orden`),
  ADD KEY `cita_id` (`cita_id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `vehiculo_id` (`vehiculo_id`),
  ADD KEY `mecanico_asignado` (`mecanico_asignado`),
  ADD KEY `idx_numero_orden` (`numero_orden`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_fecha_ingreso` (`fecha_ingreso`);

--
-- Indices de la tabla `orden_repuestos`
--
ALTER TABLE `orden_repuestos`
  ADD PRIMARY KEY (`id_orden_repuesto`),
  ADD KEY `fk_or_orden` (`id_orden`),
  ADD KEY `fk_or_repuesto` (`id_repuesto`);

--
-- Indices de la tabla `repuestos`
--
ALTER TABLE `repuestos`
  ADD PRIMARY KEY (`id_repuesto`),
  ADD UNIQUE KEY `uk_codigo` (`codigo`),
  ADD KEY `fk_categoria` (`id_categoria`),
  ADD KEY `idx_estado` (`estado`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_estado` (`estado`),
  ADD KEY `idx_rol` (`rol`);

--
-- Indices de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `placa` (`placa`),
  ADD KEY `idx_placa` (`placa`),
  ADD KEY `idx_cliente` (`cliente_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categorias_repuesto`
--
ALTER TABLE `categorias_repuesto`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=155;

--
-- AUTO_INCREMENT de la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  MODIFY `id_movimiento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `ordenes_trabajo`
--
ALTER TABLE `ordenes_trabajo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT de la tabla `orden_repuestos`
--
ALTER TABLE `orden_repuestos`
  MODIFY `id_orden_repuesto` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `repuestos`
--
ALTER TABLE `repuestos`
  MODIFY `id_repuesto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`usuario_asignado`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `movimientos_inventario`
--
ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `fk_mov_repuesto` FOREIGN KEY (`id_repuesto`) REFERENCES `repuestos` (`id_repuesto`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `ordenes_trabajo`
--
ALTER TABLE `ordenes_trabajo`
  ADD CONSTRAINT `ordenes_trabajo_ibfk_1` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ordenes_trabajo_ibfk_2` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ordenes_trabajo_ibfk_3` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ordenes_trabajo_ibfk_4` FOREIGN KEY (`mecanico_asignado`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `orden_repuestos`
--
ALTER TABLE `orden_repuestos`
  ADD CONSTRAINT `fk_or_orden` FOREIGN KEY (`id_orden`) REFERENCES `ordenes_trabajo` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_or_repuesto` FOREIGN KEY (`id_repuesto`) REFERENCES `repuestos` (`id_repuesto`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `repuestos`
--
ALTER TABLE `repuestos`
  ADD CONSTRAINT `fk_rep_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias_repuesto` (`id_categoria`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD CONSTRAINT `vehiculos_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
