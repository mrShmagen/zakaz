-- phpMyAdmin SQL Dump
-- version 5.2.1-1.el8
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Дек 22 2026 г., 23:31
-- Версия сервера: 5.7.44-48
-- Версия PHP: 8.2.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `u1677858_kod`
--

-- --------------------------------------------------------

--
-- Структура таблицы `byfer`
--

CREATE TABLE `byfer` (
  `id` int(11) NOT NULL,
  `kod` varchar(11) NOT NULL,
  `name_byfer` text NOT NULL,
  `kratnost` int(11) NOT NULL,
  `shop_0` int(11) NOT NULL,
  `shop_1` int(11) NOT NULL,
  `shop_2` int(11) NOT NULL,
  `shop_3` int(11) NOT NULL,
  `shop_4` int(11) NOT NULL,
  `shop_5` int(11) NOT NULL,
  `shop_6` int(11) NOT NULL,
  `shop_7` int(11) NOT NULL,
  `byfer` int(11) NOT NULL,
  `group_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `byfer_old`
--

CREATE TABLE `byfer_old` (
  `id` int(11) NOT NULL,
  `kod` varchar(11) NOT NULL,
  `name_byfer` text NOT NULL,
  `kratnost` int(11) NOT NULL,
  `shop_0` int(11) NOT NULL,
  `shop_1` int(11) NOT NULL,
  `shop_2` int(11) NOT NULL,
  `shop_3` int(11) NOT NULL,
  `shop_4` int(11) NOT NULL,
  `shop_5` int(11) NOT NULL,
  `shop_6` int(11) NOT NULL,
  `shop_7` int(11) NOT NULL,
  `byfer` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `byfer_t`
--

CREATE TABLE `byfer_t` (
  `id` int(11) NOT NULL,
  `kod` varchar(11) NOT NULL,
  `name_byfer` text NOT NULL,
  `kratnost` int(11) NOT NULL,
  `shop_1` int(11) NOT NULL,
  `shop_2` int(11) NOT NULL,
  `shop_3` int(11) NOT NULL,
  `shop_4` int(11) NOT NULL,
  `shop_5` int(11) NOT NULL,
  `shop_6` int(11) NOT NULL,
  `shop_7` int(11) NOT NULL,
  `byfer` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item`
--

CREATE TABLE `item` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `astr_ost` int(11) NOT NULL,
  `astr_ras` int(11) NOT NULL,
  `astr_min` int(11) NOT NULL,
  `gres_ost` int(11) NOT NULL,
  `gres_ras` int(11) NOT NULL,
  `gres_min` int(11) NOT NULL,
  `bog_ost` int(11) NOT NULL,
  `bog_ras` int(11) NOT NULL,
  `bog_min` int(11) NOT NULL,
  `avt_ost` int(11) NOT NULL,
  `avt_ras` int(11) NOT NULL,
  `avt_min` int(11) NOT NULL,
  `kie_ost` int(11) NOT NULL,
  `kie_ras` int(11) NOT NULL,
  `kie_min` int(11) NOT NULL,
  `zar_ost` int(11) NOT NULL,
  `zar_ras` int(11) NOT NULL,
  `zar_min` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_1`
--

CREATE TABLE `item_1` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_1_old`
--

CREATE TABLE `item_1_old` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_dann`
--

CREATE TABLE `item_dann` (
  `id_ai` int(11) NOT NULL,
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `shop` text NOT NULL,
  `ostatok` int(11) NOT NULL,
  `oper` text NOT NULL,
  `date` date NOT NULL,
  `colvo` int(11) NOT NULL,
  `prihod` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_dann_old`
--

CREATE TABLE `item_dann_old` (
  `id_ai` int(11) NOT NULL,
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `shop` text NOT NULL,
  `ostatok` int(11) NOT NULL,
  `oper` text NOT NULL,
  `date` date NOT NULL,
  `colvo` int(11) NOT NULL,
  `prihod` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_investtorg`
--

CREATE TABLE `item_investtorg` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `astr_ost` int(11) NOT NULL,
  `astr_ras` int(11) NOT NULL,
  `astr_min` int(11) NOT NULL,
  `gres_ost` int(11) NOT NULL,
  `gres_ras` int(11) NOT NULL,
  `gres_min` int(11) NOT NULL,
  `bog_ost` int(11) NOT NULL,
  `bog_ras` int(11) NOT NULL,
  `bog_min` int(11) NOT NULL,
  `avt_ost` int(11) NOT NULL,
  `avt_ras` int(11) NOT NULL,
  `avt_min` int(11) NOT NULL,
  `kie_ost` int(11) NOT NULL,
  `kie_ras` int(11) NOT NULL,
  `kie_min` int(11) NOT NULL,
  `zar_ost` int(11) NOT NULL,
  `zar_ras` int(11) NOT NULL,
  `zar_min` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_investtorg_1`
--

CREATE TABLE `item_investtorg_1` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_investtorg_dann`
--

CREATE TABLE `item_investtorg_dann` (
  `id_ai` int(11) NOT NULL,
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `shop` text NOT NULL,
  `ostatok` int(11) NOT NULL,
  `oper` text NOT NULL,
  `date` date NOT NULL,
  `colvo` int(11) NOT NULL,
  `prihod` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_krym`
--

CREATE TABLE `item_krym` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `astr_ost` int(11) NOT NULL,
  `astr_ras` int(11) NOT NULL,
  `astr_min` int(11) NOT NULL,
  `bog_ost` int(11) NOT NULL,
  `bog_ras` int(11) NOT NULL,
  `bog_min` int(11) NOT NULL,
  `avt_ost` int(11) NOT NULL,
  `avt_ras` int(11) NOT NULL,
  `avt_min` int(11) NOT NULL,
  `kie_ost` int(11) NOT NULL,
  `kie_ras` int(11) NOT NULL,
  `kie_min` int(11) NOT NULL,
  `prihod` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_old`
--

CREATE TABLE `item_old` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `astr_ost` int(11) NOT NULL,
  `astr_ras` int(11) NOT NULL,
  `astr_min` int(11) NOT NULL,
  `gres_ost` int(11) NOT NULL,
  `gres_ras` int(11) NOT NULL,
  `gres_min` int(11) NOT NULL,
  `bog_ost` int(11) NOT NULL,
  `bog_ras` int(11) NOT NULL,
  `bog_min` int(11) NOT NULL,
  `avt_ost` int(11) NOT NULL,
  `avt_ras` int(11) NOT NULL,
  `avt_min` int(11) NOT NULL,
  `kie_ost` int(11) NOT NULL,
  `kie_ras` int(11) NOT NULL,
  `kie_min` int(11) NOT NULL,
  `zar_ost` int(11) NOT NULL,
  `zar_ras` int(11) NOT NULL,
  `zar_min` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `item_shop`
--

CREATE TABLE `item_shop` (
  `id` int(11) NOT NULL,
  `shops` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `krya_item`
--

CREATE TABLE `krya_item` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `astr_ost` int(11) NOT NULL,
  `astr_ras` int(11) NOT NULL,
  `astr_min` int(11) NOT NULL,
  `gres_ost` int(11) NOT NULL,
  `gres_ras` int(11) NOT NULL,
  `gres_min` int(11) NOT NULL,
  `bog_ost` int(11) NOT NULL,
  `bog_ras` int(11) NOT NULL,
  `bog_min` int(11) NOT NULL,
  `avt_ost` int(11) NOT NULL,
  `avt_ras` int(11) NOT NULL,
  `avt_min` int(11) NOT NULL,
  `kie_ost` int(11) NOT NULL,
  `kie_ras` int(11) NOT NULL,
  `kie_min` int(11) NOT NULL,
  `zar_ost` int(11) NOT NULL,
  `zar_ras` int(11) NOT NULL,
  `zar_min` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `krya_item_1`
--

CREATE TABLE `krya_item_1` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `krya_item_dann`
--

CREATE TABLE `krya_item_dann` (
  `id_ai` int(11) NOT NULL,
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `shop` text NOT NULL,
  `ostatok` int(11) NOT NULL,
  `oper` text NOT NULL,
  `date` date NOT NULL,
  `colvo` int(11) NOT NULL,
  `prihod` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `real_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `analysis_days` int(11) NOT NULL DEFAULT '14',
  `use_month_half` tinyint(1) NOT NULL DEFAULT '1',
  `order_type` varchar(10) DEFAULT 'shop'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `byfer`
--
ALTER TABLE `byfer`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `byfer_old`
--
ALTER TABLE `byfer_old`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `byfer_t`
--
ALTER TABLE `byfer_t`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item`
--
ALTER TABLE `item`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_1`
--
ALTER TABLE `item_1`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_1_old`
--
ALTER TABLE `item_1_old`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_dann`
--
ALTER TABLE `item_dann`
  ADD PRIMARY KEY (`id_ai`);

--
-- Индексы таблицы `item_dann_old`
--
ALTER TABLE `item_dann_old`
  ADD PRIMARY KEY (`id_ai`);

--
-- Индексы таблицы `item_investtorg`
--
ALTER TABLE `item_investtorg`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_investtorg_1`
--
ALTER TABLE `item_investtorg_1`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_investtorg_dann`
--
ALTER TABLE `item_investtorg_dann`
  ADD PRIMARY KEY (`id_ai`);

--
-- Индексы таблицы `item_krym`
--
ALTER TABLE `item_krym`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_old`
--
ALTER TABLE `item_old`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `item_shop`
--
ALTER TABLE `item_shop`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `krya_item`
--
ALTER TABLE `krya_item`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `krya_item_1`
--
ALTER TABLE `krya_item_1`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `krya_item_dann`
--
ALTER TABLE `krya_item_dann`
  ADD PRIMARY KEY (`id_ai`);

--
-- Индексы таблицы `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `byfer`
--
ALTER TABLE `byfer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `byfer_old`
--
ALTER TABLE `byfer_old`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `byfer_t`
--
ALTER TABLE `byfer_t`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item`
--
ALTER TABLE `item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_1`
--
ALTER TABLE `item_1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_1_old`
--
ALTER TABLE `item_1_old`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_dann`
--
ALTER TABLE `item_dann`
  MODIFY `id_ai` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_dann_old`
--
ALTER TABLE `item_dann_old`
  MODIFY `id_ai` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_investtorg`
--
ALTER TABLE `item_investtorg`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_investtorg_1`
--
ALTER TABLE `item_investtorg_1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_investtorg_dann`
--
ALTER TABLE `item_investtorg_dann`
  MODIFY `id_ai` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_krym`
--
ALTER TABLE `item_krym`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_old`
--
ALTER TABLE `item_old`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `item_shop`
--
ALTER TABLE `item_shop`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `krya_item`
--
ALTER TABLE `krya_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `krya_item_1`
--
ALTER TABLE `krya_item_1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `krya_item_dann`
--
ALTER TABLE `krya_item_dann`
  MODIFY `id_ai` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
