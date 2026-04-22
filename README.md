# 🏢 Reservation API

API REST professionnelle de réservation de salles et de matériel, développée avec **Symfony 7**, **Doctrine ORM** et **MySQL**.

## 🎯 Objectif du projet

Cette API permet de gérer un système complet de réservation :

- réservation de salles
- réservation de matériel
- gestion des conflits de planning
- validation des réservations par un administrateur

Ce projet a été réalisé dans le but de démontrer des compétences backend solides en **Symfony**, **architecture API**, **sécurité** et **logique métier**.

---

## 🚀 Technologies utilisées

- PHP 8.2
- Symfony 7
- Doctrine ORM
- MySQL / MariaDB
- JWT Authentication (LexikJWTAuthenticationBundle)
- JSON API

---

## 🏗️ Architecture

Le projet suit une architecture en couches :

- **Controller** : gestion des requêtes HTTP et réponses JSON
- **Service** : logique métier (gestion des conflits, validation)
- **Repository** : accès aux données
- **Entity** : modèle de données
- **Security (JWT + Roles)** : authentification et autorisation

---

## 🔐 Authentification

L’API utilise **JWT (JSON Web Token)**.

👉 Après connexion, un token est généré et doit être envoyé dans chaque requête protégée :

```http
Authorization: Bearer VOTRE_TOKEN