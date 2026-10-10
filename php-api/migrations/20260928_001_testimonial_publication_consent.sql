-- Existing testimonials intentionally receive no consent record.
-- Publishing them again requires collecting a new explicit agreement.
CREATE TABLE IF NOT EXISTS testimonial_publication_consents (
    testimonial_id BIGINT PRIMARY KEY,
    accepted_at VARCHAR(40) NOT NULL,
    policy_version VARCHAR(40) NOT NULL,
    CONSTRAINT fk_testimonial_consent FOREIGN KEY (testimonial_id) REFERENCES testimonials(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Remove the publication flag on historical reviews with no recorded consent.
-- This remains safe if the prior application code is restored later.
UPDATE testimonials AS t
LEFT JOIN testimonial_publication_consents AS c ON c.testimonial_id = t.id
SET t.approved = 0
WHERE t.approved = 1 AND c.testimonial_id IS NULL;
