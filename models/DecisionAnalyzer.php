<?php
// Chemin: models/DecisionAnalyzer.php
// VERSION FINALE AVEC BILAN DÉTAILLÉ

class DecisionAnalyzer {
    private $conn;
    
    public function __construct($db) {
        if (!$db) {
            throw new Exception("Connexion à la base de données invalide");
        }
        $this->conn = $db;
    }
    
    // 1️⃣ Analyse Budget
    public function analyzeBudgetImpact($demande_id) {
        try {
            $query = "SELECT d.id, d.demandeur_id,
                      COALESCE(d.montant, 0) as montant,
                      u.service 
                      FROM demandes d
                      INNER JOIN users u ON d.demandeur_id = u.id
                      WHERE d.id = :demande_id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':demande_id', $demande_id, PDO::PARAM_INT);
            $stmt->execute();
            $demande = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$demande) {
                return ['status' => 'error', 'message' => 'Demande introuvable'];
            }
            
            $mois = date('n');
            $annee = date('Y');
            
            $query_budget = "SELECT * FROM budget_tracking 
                            WHERE service = :service 
                            AND mois = :mois 
                            AND annee = :annee";
            
            $stmt_budget = $this->conn->prepare($query_budget);
            $stmt_budget->bindParam(':service', $demande['service'], PDO::PARAM_STR);
            $stmt_budget->bindParam(':mois', $mois, PDO::PARAM_INT);
            $stmt_budget->bindParam(':annee', $annee, PDO::PARAM_INT);
            $stmt_budget->execute();
            $budget = $stmt_budget->fetch(PDO::FETCH_ASSOC);
            
            if (!$budget) {
                // Chercher le dernier budget disponible
                $query_last = "SELECT * FROM budget_tracking 
                              WHERE service = :service 
                              ORDER BY annee DESC, mois DESC 
                              LIMIT 1";
                
                $stmt_last = $this->conn->prepare($query_last);
                $stmt_last->bindParam(':service', $demande['service'], PDO::PARAM_STR);
                $stmt_last->execute();
                $budget = $stmt_last->fetch(PDO::FETCH_ASSOC);
                
                if (!$budget) {
                    return [
                        'status' => 'no_budget_data',
                        'message' => "Aucune donnée budgétaire pour {$demande['service']}"
                    ];
                }
            }
            
            $montant = floatval($demande['montant']);
            $budget_initial = floatval($budget['budget_initial']);
            $budget_utilise = floatval($budget['budget_utilise']);
            $budget_restant = $budget_initial - $budget_utilise;
            $nouveau_restant = $budget_restant - $montant;
            
            $pourcentage_utilise = $budget_initial > 0 
                ? (($budget_utilise + $montant) / $budget_initial) * 100 
                : 0;
            
            $safe = $nouveau_restant >= 0;
            $risk_level = 'low';
            $risk_color = 'success';
            
            if ($pourcentage_utilise > 90) {
                $risk_level = 'high';
                $risk_color = 'danger';
            } elseif ($pourcentage_utilise > 70) {
                $risk_level = 'medium';
                $risk_color = 'warning';
            }
            
            $query_pending = "SELECT 
                             COUNT(*) as total,
                             COALESCE(SUM(d.montant), 0) as total_montant
                             FROM demandes d
                             INNER JOIN users u ON d.demandeur_id = u.id
                             WHERE u.service = :service 
                             AND d.statut = 'en_attente'
                             AND d.id != :demande_id";
            
            $stmt_pending = $this->conn->prepare($query_pending);
            $stmt_pending->bindParam(':service', $demande['service'], PDO::PARAM_STR);
            $stmt_pending->bindParam(':demande_id', $demande_id, PDO::PARAM_INT);
            $stmt_pending->execute();
            $pending = $stmt_pending->fetch(PDO::FETCH_ASSOC);
            
            return [
                'status' => 'success',
                'montant' => $montant,
                'budget_initial' => $budget_initial,
                'budget_utilise' => $budget_utilise,
                'budget_restant' => $budget_restant,
                'nouveau_restant' => $nouveau_restant,
                'pourcentage_utilise' => round($pourcentage_utilise, 2),
                'safe' => $safe,
                'risk_level' => $risk_level,
                'risk_color' => $risk_color,
                'pending_count' => intval($pending['total']),
                'pending_montant' => floatval($pending['total_montant']),
                'service' => $demande['service']
            ];
            
        } catch (PDOException $e) {
            error_log("ERREUR analyzeBudgetImpact: " . $e->getMessage());
            return ['status' => 'error', 'message' => 'Erreur base de données'];
        }
    }
    
    // 2️⃣ Analyse Demandes Similaires
    public function analyzeSimilarDemandes($demande_id) {
        try {
            $query = "SELECT type_besoin_id FROM demandes WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $demande_id, PDO::PARAM_INT);
            $stmt->execute();
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$current) {
                return ['status' => 'error', 'total' => 0];
            }
            
            $query_similar = "SELECT 
                             COUNT(*) as total,
                             SUM(CASE WHEN statut = 'validee' THEN 1 ELSE 0 END) as acceptees,
                             SUM(CASE WHEN statut = 'rejetee' THEN 1 ELSE 0 END) as refusees,
                             AVG(COALESCE(montant, 0)) as montant_moyen
                             FROM demandes
                             WHERE type_besoin_id = :type_id
                             AND id != :demande_id
                             AND statut IN ('validee', 'rejetee')";
            
            $stmt_similar = $this->conn->prepare($query_similar);
            $stmt_similar->bindParam(':type_id', $current['type_besoin_id'], PDO::PARAM_INT);
            $stmt_similar->bindParam(':demande_id', $demande_id, PDO::PARAM_INT);
            $stmt_similar->execute();
            $similar = $stmt_similar->fetch(PDO::FETCH_ASSOC);
            
            $total = intval($similar['total']);
            $taux_succes = $total > 0 ? (intval($similar['acceptees']) / $total) * 100 : 0;
            
            return [
                'status' => 'success',
                'total' => $total,
                'acceptees' => intval($similar['acceptees']),
                'refusees' => intval($similar['refusees']),
                'taux_succes' => round($taux_succes, 2),
                'montant_moyen' => round(floatval($similar['montant_moyen']), 2)
            ];
        } catch (PDOException $e) {
            error_log("ERREUR analyzeSimilarDemandes: " . $e->getMessage());
            return ['status' => 'error', 'total' => 0];
        }
    }
    
    // 3️⃣ Performance Employé
    public function analyzeEmployeePerformance($user_id) {
        try {
            $query = "SELECT * FROM employee_performance WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->execute();
            $perf = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$perf) {
                return [
                    'status' => 'no_data',
                    'total_demandes' => 0,
                    'demandes_acceptees' => 0,
                    'demandes_refusees' => 0,
                    'taux_acceptation' => 0,
                    'taux_completion' => 0,
                    'score_fiabilite' => 50,
                    'evaluation' => 'moyen',
                    'badge_color' => 'warning'
                ];
            }
            
            $total = intval($perf['total_demandes']);
            $taux_acceptation = $total > 0 ? (intval($perf['demandes_acceptees']) / $total) * 100 : 0;
            $score_fiabilite = floatval($perf['score_fiabilite']);
            
            $evaluation = 'moyen';
            $badge_color = 'warning';
            
            if ($score_fiabilite >= 80 && $taux_acceptation >= 70) {
                $evaluation = 'excellent';
                $badge_color = 'success';
            } elseif ($score_fiabilite < 50 || $taux_acceptation < 40) {
                $evaluation = 'faible';
                $badge_color = 'danger';
            }
            
            return [
                'status' => 'success',
                'total_demandes' => $total,
                'demandes_acceptees' => intval($perf['demandes_acceptees']),
                'demandes_refusees' => intval($perf['demandes_refusees']),
                'taux_acceptation' => round($taux_acceptation, 2),
                'taux_completion' => floatval($perf['taux_completion']),
                'score_fiabilite' => $score_fiabilite,
                'evaluation' => $evaluation,
                'badge_color' => $badge_color
            ];
        } catch (PDOException $e) {
            error_log("ERREUR analyzeEmployeePerformance: " . $e->getMessage());
            return ['status' => 'error', 'evaluation' => 'moyen', 'badge_color' => 'warning'];
        }
    }
    
    // 4️⃣ Charge du Service
    public function analyzeTeamLoad($service) {
        try {
            $query = "SELECT 
                      COUNT(*) as total_en_cours,
                      SUM(CASE WHEN d.statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
                      SUM(CASE WHEN d.statut = 'en_traitement' THEN 1 ELSE 0 END) as en_traitement
                      FROM demandes d
                      INNER JOIN users u ON d.demandeur_id = u.id
                      WHERE u.service = :service
                      AND d.statut IN ('en_attente', 'en_traitement', 'validee')";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':service', $service, PDO::PARAM_STR);
            $stmt->execute();
            $load = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $total = intval($load['total_en_cours']);
            $niveau = 'normal';
            $couleur = 'success';
            
            if ($total > 10) {
                $niveau = 'élevé';
                $couleur = 'danger';
            } elseif ($total > 5) {
                $niveau = 'moyen';
                $couleur = 'warning';
            }
            
            return [
                'total_en_cours' => $total,
                'en_attente' => intval($load['en_attente']),
                'en_traitement' => intval($load['en_traitement']),
                'niveau' => $niveau,
                'couleur' => $couleur
            ];
        } catch (PDOException $e) {
            error_log("ERREUR analyzeTeamLoad: " . $e->getMessage());
            return [
                'total_en_cours' => 0,
                'en_attente' => 0,
                'en_traitement' => 0,
                'niveau' => 'inconnu',
                'couleur' => 'secondary'
            ];
        }
    }
    
    // 5️⃣ Recommandation Finale AVEC BILAN DÉTAILLÉ
    public function getFinalRecommendation($demande_id, $user_id, $service) {
        $budget = $this->analyzeBudgetImpact($demande_id);
        $similar = $this->analyzeSimilarDemandes($demande_id);
        $performance = $this->analyzeEmployeePerformance($user_id);
        $team_load = $this->analyzeTeamLoad($service);
        
        // === CALCUL DU SCORE AVEC DÉTAILS ===
        $score_details = [];
        $score = 0;
        $max_score = 100;
        
        // 📊 BUDGET (35 points)
        $budget_score = 0;
        $budget_justification = '';
        
        if ($budget && $budget['status'] == 'success') {
            if (!$budget['safe']) {
                $budget_score = 0;
                $budget_justification = "❌ Budget insuffisant : dépassement de " . number_format(abs($budget['nouveau_restant']), 2) . " DH";
            } elseif ($budget['pourcentage_utilise'] < 60) {
                $budget_score = 35;
                $budget_justification = "✅ Excellent : Budget largement disponible ({$budget['pourcentage_utilise']}% utilisé)";
            } elseif ($budget['pourcentage_utilise'] < 75) {
                $budget_score = 28;
                $budget_justification = "✓ Bon : Budget suffisant ({$budget['pourcentage_utilise']}% utilisé)";
            } elseif ($budget['pourcentage_utilise'] < 90) {
                $budget_score = 18;
                $budget_justification = "⚠️ Moyen : Budget serré ({$budget['pourcentage_utilise']}% utilisé)";
            } else {
                $budget_score = 8;
                $budget_justification = "⚠️ Critique : Budget presque épuisé ({$budget['pourcentage_utilise']}% utilisé)";
            }
        } else {
            $budget_score = 15;
            $budget_justification = "⚠️ Aucune donnée budgétaire - Score neutre attribué";
        }
        
        $score += $budget_score;
        $score_details[] = [
            'critere' => 'Impact Budgétaire',
            'score' => $budget_score,
            'max' => 35,
            'pourcentage' => round(($budget_score / 35) * 100, 1),
            'justification' => $budget_justification
        ];
        
        // 📈 HISTORIQUE (30 points)
        $historique_score = 0;
        $historique_justification = '';
        
        if ($similar && $similar['total'] > 0) {
            $taux = $similar['taux_succes'];
            if ($taux > 80) {
                $historique_score = 30;
                $historique_justification = "✅ Excellent historique : {$taux}% de réussite sur {$similar['total']} demandes similaires";
            } elseif ($taux > 60) {
                $historique_score = 22;
                $historique_justification = "✓ Bon historique : {$taux}% de réussite sur {$similar['total']} demandes";
            } elseif ($taux > 40) {
                $historique_score = 12;
                $historique_justification = "⚠️ Historique moyen : {$taux}% de réussite sur {$similar['total']} demandes";
            } else {
                $historique_score = 5;
                $historique_justification = "❌ Historique faible : {$taux}% de réussite sur {$similar['total']} demandes";
            }
        } else {
            $historique_score = 15;
            $historique_justification = "ℹ️ Aucune demande similaire - Première du genre (score neutre)";
        }
        
        $score += $historique_score;
        $score_details[] = [
            'critere' => 'Historique Similaire',
            'score' => $historique_score,
            'max' => 30,
            'pourcentage' => round(($historique_score / 30) * 100, 1),
            'justification' => $historique_justification
        ];
        
        // 👤 PERFORMANCE DEMANDEUR (25 points)
        $perf_score = 0;
        $perf_justification = '';
        
        if ($performance['status'] == 'success') {
            $eval = $performance['evaluation'];
            $taux = $performance['taux_acceptation'];
            
            if ($eval == 'excellent') {
                $perf_score = 25;
                $perf_justification = "✅ Demandeur excellent : {$taux}% d'acceptation, {$performance['score_fiabilite']}/100 de fiabilité";
            } elseif ($eval == 'moyen') {
                $perf_score = 15;
                $perf_justification = "✓ Demandeur moyen : {$taux}% d'acceptation sur {$performance['total_demandes']} demandes";
            } else {
                $perf_score = 5;
                $perf_justification = "⚠️ Demandeur avec historique à améliorer : {$taux}% d'acceptation";
            }
        } else {
            $perf_score = 12;
            $perf_justification = "ℹ️ Nouveau demandeur - Pas d'historique (score neutre)";
        }
        
        $score += $perf_score;
        $score_details[] = [
            'critere' => 'Performance Demandeur',
            'score' => $perf_score,
            'max' => 25,
            'pourcentage' => round(($perf_score / 25) * 100, 1),
            'justification' => $perf_justification
        ];
        
        // 📋 CHARGE SERVICE (10 points)
        $charge_score = 0;
        $charge_justification = '';
        
        $niveau = $team_load['niveau'];
        $total_charge = $team_load['total_en_cours'];
        
        if ($niveau == 'normal') {
            $charge_score = 10;
            $charge_justification = "✅ Service peu chargé : {$total_charge} demandes en cours";
        } elseif ($niveau == 'moyen') {
            $charge_score = 6;
            $charge_justification = "⚠️ Service moyennement chargé : {$total_charge} demandes en cours";
        } else {
            $charge_score = 2;
            $charge_justification = "❌ Service surchargé : {$total_charge} demandes en cours";
        }
        
        $score += $charge_score;
        $score_details[] = [
            'critere' => 'Charge du Service',
            'score' => $charge_score,
            'max' => 10,
            'pourcentage' => round(($charge_score / 10) * 100, 1),
            'justification' => $charge_justification
        ];
        
        // === DÉCISION FINALE (PAS DE SCORE = 50) ===
        $pourcentage = round(($score / $max_score) * 100, 2);
        
        $decision = 'reject';
        $decision_text = 'Rejeter la demande';
        $decision_color = 'danger';
        $decision_icon = 'x-circle';
        $conditions = [];
        $bilan_final = '';
        
        if ($pourcentage >= 70) {
            $decision = 'approve';
            $decision_text = 'Approuver la demande';
            $decision_color = 'success';
            $decision_icon = 'check-circle';
            $bilan_final = "La demande présente tous les indicateurs positifs pour une approbation. Le budget est suffisant, l'historique est favorable et le demandeur a fait ses preuves.";
            
        } elseif ($pourcentage >= 51) {
            $decision = 'conditional';
            $decision_text = 'Approuver avec conditions';
            $decision_color = 'warning';
            $decision_icon = 'exclamation-triangle';
            $bilan_final = "La demande peut être approuvée mais nécessite des ajustements pour minimiser les risques identifiés.";
            
            if ($budget && $budget['status'] == 'success' && $budget['pourcentage_utilise'] > 75) {
                $conditions[] = "Réduire le montant de 20% (budget à {$budget['pourcentage_utilise']}%)";
            }
            if ($team_load['niveau'] == 'élevé') {
                $conditions[] = "Reporter l'exécution de 2 semaines (service surchargé)";
            }
            if ($performance['evaluation'] == 'faible') {
                $conditions[] = "Supervision renforcée du projet";
            }
            if (empty($conditions)) {
                $conditions[] = "Validation par un responsable senior";
            }
            
        } else {
            $decision = 'reject';
            $decision_text = 'Rejeter la demande';
            $decision_color = 'danger';
            $decision_icon = 'x-circle';
            
            // Analyser pourquoi le rejet
            $raisons = [];
            if ($budget && !$budget['safe']) {
                $raisons[] = "budget insuffisant";
            } elseif ($budget && $budget['pourcentage_utilise'] > 90) {
                $raisons[] = "budget presque épuisé";
            }
            if ($similar && $similar['taux_succes'] < 40) {
                $raisons[] = "faible taux de succès historique";
            }
            if ($performance['evaluation'] == 'faible') {
                $raisons[] = "historique du demandeur défavorable";
            }
            if ($team_load['niveau'] == 'élevé') {
                $raisons[] = "service surchargé";
            }
            
            if (!empty($raisons)) {
                $bilan_final = "Le rejet est recommandé en raison de : " . implode(', ', $raisons) . ". Une révision de la demande est conseillée avant resoumission.";
            } else {
                $bilan_final = "Le score global est insuffisant pour une approbation. Plusieurs critères nécessitent d'être améliorés avant de pouvoir accepter cette demande.";
            }
        }
        
        return [
            'score' => $score,
            'max_score' => $max_score,
            'pourcentage' => $pourcentage,
            'decision' => $decision,
            'decision_text' => $decision_text,
            'decision_color' => $decision_color,
            'decision_icon' => $decision_icon,
            'conditions' => $conditions,
            'bilan_final' => $bilan_final,
            'score_details' => $score_details,
            'budget' => $budget,
            'similar' => $similar,
            'performance' => $performance,
            'team_load' => $team_load
        ];
    }
}
?>