CREATE TRIGGER `T_COMPETITION_CPT_Check_Organisateur` BEFORE INSERT ON `T_COMPETITION_CPT`
 FOR EACH ROW BEGIN
    DECLARE v_role_nom VARCHAR(50);
    SELECT R.ROL_Nom INTO v_role_nom
    FROM T_UTILISATEUR_UTL U
    INNER JOIN T_ROLE_ROL R ON U.ROL_Id = R.ROL_Id
    WHERE U.UTL_Mail = NEW.UTL_Mail;
    IF v_role_nom <> 'Organisateur' THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Erreur : L''utilisateur assigné à la compétition doit avoir le rôle Organisateur.';
    END IF;

END
CREATE TRIGGER `T_COMPETITION_CPT_Check_Organisateur_Update` BEFORE UPDATE ON `T_COMPETITION_CPT`
 FOR EACH ROW BEGIN
    DECLARE v_role_nom VARCHAR(50);
    IF NEW.UTL_Mail <> OLD.UTL_Mail THEN
        
        SELECT R.ROL_Nom INTO v_role_nom
        FROM T_UTILISATEUR_UTL U
        INNER JOIN T_ROLE_ROL R ON U.ROL_Id = R.ROL_Id
        WHERE U.UTL_Mail = NEW.UTL_Mail;

        IF v_role_nom <> 'Organisateur' THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Erreur : Le nouvel organisateur doit avoir le rôle Organisateur.';
        END IF;
    END IF;

END


alter TABLE T_MATCH_MTC ADD CONSTRAINT CH_Equipe CHECK (T_MATCH_MTC.EQP_Nom <> T_MATCH_MTC.EQP_Nom_EquipeB);



alter table T_COMPETITION_CPT
add CONSTRAINT CHECK_DATE CHECK(T_COMPETITION_CPT.CPT_DateDebut<= T_COMPETITION_CPT.CPT_DateFin)

















