-- Comptes de test RideM'lamina
-- Mot de passe: Admin123!, Gestion123!, Guichet123!
INSERT OR IGNORE INTO utilisateurs (nom, email, mot_de_passe, role, actif) VALUES
('Administrateur test', 'admin@ridemlamina.mg', '$2y$10$2Wyq9GiU94H2vXsoxDxfV.bdVN99/HZkwPvXlk6vJBImFQqUd/WD6', 'administrateur', 1),
('Gestionnaire test', 'gestionnaire@ridemlamina.mg', '$2y$10$QuOFvoxWvPfyUwGX8JC3.e.1x81q6uA4Vbz4OFH81kfH4cBjvnQei', 'gestionnaire', 1),
('Guichetier test', 'guichetier@ridemlamina.mg', '$2y$10$Qa7SS9BDClGBqqYiIFfCU.7ORbVR.cmnEcNveGHJ.HPxQ2BaEFIyy', 'guichetier', 1);
