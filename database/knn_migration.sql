-- ============================================================
-- LMSNow - KNN Classification Migration
-- Run once against the lmsnow database
-- ============================================================

USE lmsnow;

ALTER TABLE incidents
  ADD COLUMN knn_predicted_category VARCHAR(100) NULL     AFTER category,
  ADD COLUMN knn_confidence         DECIMAL(4,3) NULL     AFTER knn_predicted_category,
  ADD COLUMN knn_status             ENUM('unclassified','confirmed','reclassified')
                                    NOT NULL DEFAULT 'unclassified' AFTER knn_confidence,
  ADD COLUMN knn_validated_by       INT UNSIGNED NULL     AFTER knn_status,
  ADD COLUMN knn_validated_at       DATETIME NULL         AFTER knn_validated_by;

ALTER TABLE incidents
  ADD INDEX idx_knn_status (knn_status),
  ADD CONSTRAINT fk_knn_validated_by
      FOREIGN KEY (knn_validated_by) REFERENCES users(id) ON DELETE SET NULL;
