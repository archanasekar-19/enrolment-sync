CREATE TABLE IF NOT EXISTS people (
    id                BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email             TEXT        NOT NULL,
    first_name        TEXT        NOT NULL,
    last_name         TEXT        NOT NULL,
    source_updated_at TIMESTAMPTZ NOT NULL,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT people_email_unique     UNIQUE (email),
    CONSTRAINT people_email_normalised CHECK (email = lower(btrim(email)))
);

CREATE TABLE IF NOT EXISTS enrolments (
    id                BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    person_id         BIGINT      NOT NULL REFERENCES people (id) ON DELETE CASCADE,
    course_code       TEXT        NOT NULL,
    role              TEXT        NOT NULL,
    starts_at         TIMESTAMPTZ NOT NULL,
    ends_at           TIMESTAMPTZ NOT NULL,
    status            TEXT        NOT NULL,
    source_updated_at TIMESTAMPTZ NOT NULL,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT enrolments_person_course_unique UNIQUE (person_id, course_code)
);