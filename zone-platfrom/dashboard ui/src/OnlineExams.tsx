import { useMemo, useState, type FormEvent } from "react";
import { Badge, Panel, button, select, subtitle } from "./ui";

type School = { id: string; name: string; city: string; level: string };
type Group = { id: number; title: string };
type Question = {
  id: number;
  group_id: number;
  type: "M" | "T" | "F";
  question: string;
  marks: number;
  true_false: string | null;
  suitable_words: string | null;
  options: { title: string; correct: boolean }[];
};
type Target = { school: string; city: string; class_name: string; subject_name: string };
type Sync = { school: string; status: string; message: string | null };
type Exam = {
  id: number;
  title: string;
  year: string;
  exam_date: string;
  start_time: string;
  end_time: string;
  status: string;
  class_name: string;
  subject_name: string;
  questions: number[];
  targets: Target[];
  sync: Sync[];
};
type Result = {
  exam_id: number;
  school: string;
  student_key: string;
  student_name: string;
  city: string;
  class_name: string;
  section_name: string;
  status: string;
  obtained: number | null;
  total: number;
};
export type OnlineExamData = {
  groups: Group[];
  questions: Question[];
  exams: Exam[];
  results: Result[];
  summary: { participants: number; submitted: number; average: number | null };
  catalog: Record<string, { classes: { name: string; subjects: string[]; sections: string[] }[] }>;
};

const control = `${select} mt-2`;

export default function OnlineExams({
  data,
  directory,
  year,
  city,
  school,
  write,
  save,
}: {
  data: OnlineExamData;
  directory: School[];
  year: string;
  city: string;
  school: string;
  write: boolean;
  save: (input: Record<string, unknown>) => Promise<void>;
}) {
  const [tab, setTab] = useState(() => sessionStorage.getItem("zone-exam-tab") || "Online exams");
  const [busy, setBusy] = useState("");
  const [error, setError] = useState("");
  const [examFilter, setExamFilter] = useState("0");
  const today = new Date();
  const localDate = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}-${String(today.getDate()).padStart(2, "0")}`;
  const localTime = `${String(today.getHours()).padStart(2, "0")}:${String(today.getMinutes()).padStart(2, "0")}`;
  const schools = directory.filter(
    (row) => (city === "All cities" || row.city === city) && (school === "All schools" || row.id === school),
  );
  const exams = data.exams.filter((exam) => exam.year === year || !year);
  const results = data.results.filter(
    (row) =>
      (city === "All cities" || row.city === city) &&
      (school === "All schools" || row.school === school) &&
      (examFilter === "0" || String(row.exam_id) === examFilter),
  );
  const marked = results.filter((row) => row.obtained !== null && Number(row.total) > 0);
  const summary = {
    participants: results.length,
    submitted: results.filter((row) => row.status === "Submitted" || row.status === "Marked").length,
    average:
      marked.length === 0
        ? null
        : Math.round(
            (marked.reduce((sum, row) => sum + (Number(row.obtained) / Number(row.total)) * 100, 0) / marked.length) * 10,
          ) / 10,
  };
  const names = useMemo(() => {
    const classes = new Set<string>();
    const subjects = new Set<string>();
    const sections = new Set<string>();
    for (const row of schools) {
      for (const item of data.catalog[row.id]?.classes ?? []) {
        classes.add(item.name);
        item.subjects.forEach((name) => subjects.add(name));
        item.sections.forEach((name) => sections.add(name));
      }
    }
    return {
      classes: [...classes].sort(),
      subjects: [...subjects].sort(),
      sections: [...sections].sort(),
    };
  }, [data.catalog, schools]);

  async function submit(event: FormEvent<HTMLFormElement>, extra: Record<string, unknown> = {}) {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form));
    setBusy(String(values.action || extra.action || ""));
    setError("");
    try {
      await save({ ...values, ...extra });
      form.reset();
    } catch (problem) {
      setError(problem instanceof Error ? problem.message : "Request failed.");
    } finally {
      setBusy("");
    }
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap gap-2">
        {["Online exams", "Question bank", "Results"].map((name) => (
          <button
            key={name}
            className={tab === name ? `${button} !border-[#047653] !bg-[#047653] !text-white` : button}
            onClick={() => {
              sessionStorage.setItem("zone-exam-tab", name);
              setTab(name);
            }}
          >
            {name}
          </button>
        ))}
      </div>
      {error && (
        <p role="alert" className="text-sm text-red-800">
          {error}
        </p>
      )}
      {tab === "Question bank" && (
        <>
          {write && (
            <Panel title="Question group" description="Groups stay in the Zone database." icon="file">
              <form className="grid gap-3 sm:grid-cols-[1fr_auto]" onSubmit={(event) => submit(event, { action: "group.add" })}>
                <input className={control} name="title" required placeholder="Question group" />
                <button className={button} disabled={busy !== ""}>
                  Add group
                </button>
              </form>
            </Panel>
          )}
          {write && (
            <Panel title="Add question" description="Multiple choice, true/false, and short answer questions are supported." icon="file">
              <QuestionForm groups={data.groups} busy={busy} submit={submit} />
            </Panel>
          )}
          <Panel title="Zone question bank" description={`${data.questions.length} questions`} icon="file">
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead>
                  <tr>
                    <th className="py-2">Question</th>
                    <th>Type</th>
                    <th>Marks</th>
                  </tr>
                </thead>
                <tbody>
                  {data.questions.map((question) => (
                    <tr key={question.id} className="border-t border-[#e4ebf3]">
                      <td className="py-2">{question.question}</td>
                      <td>{question.type}</td>
                      <td>{question.marks}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Panel>
        </>
      )}
      {tab === "Online exams" && (
        <>
          {write && (
            <Panel
              title="Create online exam"
              description="Create the exam in the Zone database, assign questions, then sync it to cities and schools."
              icon="file"
            >
              <form
                className="grid gap-3 md:grid-cols-2"
                onSubmit={(event) => {
                  const selected = [...event.currentTarget.querySelectorAll<HTMLInputElement>("input[name=school]:checked")].map(
                    (input) => input.value,
                  );
                  const sections = String(new FormData(event.currentTarget).get("section_names") || "")
                    .split(",")
                    .map((name) => name.trim())
                    .filter(Boolean);
                  void submit(event, {
                    action: "exam.create",
                    year,
                    targets: selected,
                    section_names: sections,
                    auto_mark: event.currentTarget.querySelector<HTMLInputElement>("[name=auto_mark]")?.checked ? 1 : 0,
                    security_enabled: 1,
                    shuffle_enabled: 1,
                  });
                }}
              >
                <label className="text-sm font-semibold">
                  Title
                  <input className={control} name="title" required />
                </label>
                <label className="text-sm font-semibold">
                  Date
                  <input className={control} name="date" type="date" defaultValue={localDate} required />
                </label>
                <label className="text-sm font-semibold">
                  Start time
                  <input className={control} name="start_time" type="time" defaultValue={localTime} required />
                </label>
                <label className="text-sm font-semibold">
                  End time
                  <input className={control} name="end_time" type="time" defaultValue="23:59" required />
                </label>
                <label className="text-sm font-semibold">
                  End date
                  <input className={control} name="end_date" type="date" defaultValue={localDate} required />
                </label>
                <label className="text-sm font-semibold">
                  Pass percentage
                  <input className={control} name="percentage" type="number" min={1} max={100} defaultValue={50} required />
                </label>
                <label className="text-sm font-semibold">
                  Class name
                  <input className={control} name="class_name" list="zone-exam-classes" required />
                  <datalist id="zone-exam-classes">
                    {names.classes.map((name) => (
                      <option key={name} value={name} />
                    ))}
                  </datalist>
                </label>
                <label className="text-sm font-semibold">
                  Subject name
                  <input className={control} name="subject_name" list="zone-exam-subjects" required />
                  <datalist id="zone-exam-subjects">
                    {names.subjects.map((name) => (
                      <option key={name} value={name} />
                    ))}
                  </datalist>
                </label>
                <label className="text-sm font-semibold">
                  Sections
                  <input className={control} name="section_names" placeholder="Leave blank for every matching section" />
                </label>
                <label className="text-sm font-semibold md:col-span-2">
                  Instructions
                  <textarea className={control} name="instruction" rows={3} />
                </label>
                <label className="flex items-center gap-2 text-sm font-semibold">
                  <input name="auto_mark" type="checkbox" defaultChecked />
                  Automatic marking
                </label>
                <div className="md:col-span-2">
                  <p className="text-sm font-semibold">Schools</p>
                  <div className="mt-2 grid max-h-48 gap-2 overflow-y-auto sm:grid-cols-2">
                    {schools.map((row) => (
                      <label key={row.id} className="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="school" value={row.id} />
                        {row.name} · {row.city}
                      </label>
                    ))}
                  </div>
                </div>
                <button className={button} disabled={busy !== ""}>
                  Save exam
                </button>
              </form>
            </Panel>
          )}
          {exams.map((exam) => (
            <Panel
              key={exam.id}
              title={exam.title}
              description={`${exam.class_name} · ${exam.subject_name} · ${exam.exam_date} ${exam.start_time}-${exam.end_time}`}
              icon="file"
            >
              <div className="space-y-3">
                <p className={subtitle}>
                  <Badge label={exam.status} /> {exam.targets.length} schools · {exam.questions.length} questions ·{" "}
                  {exam.sync.filter((row) => row.status === "Applied" || row.status === "Published").length} applied
                </p>
                {write && exam.status === "draft" && (
                  <form
                    className="space-y-2"
                    onSubmit={(event) => {
                      const ids = [...event.currentTarget.querySelectorAll<HTMLInputElement>("input[name=question]:checked")].map(
                        (input) => Number(input.value),
                      );
                      void submit(event, { action: "exam.assign", exam_id: exam.id, question_ids: ids });
                    }}
                  >
                    <div className="grid max-h-40 gap-2 overflow-y-auto">
                      {data.questions.map((question) => (
                        <label key={question.id} className="flex items-center gap-2 text-sm">
                          <input
                            type="checkbox"
                            name="question"
                            value={question.id}
                            defaultChecked={exam.questions.includes(question.id)}
                          />
                          {question.question}
                        </label>
                      ))}
                    </div>
                    <button className={button} disabled={busy !== ""}>
                      Assign questions
                    </button>
                  </form>
                )}
                {write && (
                  <div className="flex flex-wrap gap-2">
                    <button
                      className={button}
                      disabled={busy !== ""}
                      onClick={() => void save({ action: "exam.sync", exam_id: exam.id }).catch((problem) => setError(problem.message))}
                    >
                      Sync to Cities and Schools
                    </button>
                    <button
                      className={button}
                      disabled={busy !== "" || (exam.status !== "synced" && exam.status !== "published")}
                      onClick={() =>
                        void save({ action: "exam.publish", exam_id: exam.id }).catch((problem) => setError(problem.message))
                      }
                    >
                      Publish
                    </button>
                  </div>
                )}
                <div className="overflow-x-auto">
                  <table className="w-full text-left text-sm">
                    <thead>
                      <tr>
                        <th className="py-2">School</th>
                        <th>Status</th>
                        <th>Message</th>
                      </tr>
                    </thead>
                    <tbody>
                      {exam.sync.map((row) => (
                        <tr key={row.school} className="border-t border-[#e4ebf3]">
                          <td className="py-2">{directory.find((item) => item.id === row.school)?.name ?? row.school}</td>
                          <td>{row.status}</td>
                          <td>{row.message}</td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </Panel>
          ))}
        </>
      )}
      {tab === "Results" && (
        <Panel
          title="Consolidated participation"
          description={`${summary.participants} participants · ${summary.submitted} submitted${
            summary.average === null ? "" : ` · average ${summary.average}%`
          }`}
          icon="file"
        >
          <div className="mb-4 flex flex-wrap items-end gap-3">
            <label className="text-sm font-semibold">
              Exam
              <select className={control} value={examFilter} onChange={(event) => setExamFilter(event.target.value)}>
                <option value="0">All exams</option>
                {exams.map((exam) => (
                  <option key={exam.id} value={exam.id}>
                    {exam.title}
                  </option>
                ))}
              </select>
            </label>
            <button
              className={button}
              type="button"
              onClick={() => {
                const header = ["Student", "City", "School", "Class", "Section", "Exam", "Status", "Obtained", "Total"];
                const lines = [header.join(",")].concat(
                  results.map((row) =>
                    [
                      row.student_name,
                      row.city,
                      directory.find((item) => item.id === row.school)?.name ?? row.school,
                      row.class_name,
                      row.section_name,
                      exams.find((exam) => exam.id === row.exam_id)?.title ?? String(row.exam_id),
                      row.status,
                      row.obtained ?? "",
                      row.total,
                    ]
                      .map((value) => `"${String(value).replaceAll('"', '""')}"`)
                      .join(","),
                  ),
                );
                const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8" });
                const link = document.createElement("a");
                link.href = URL.createObjectURL(blob);
                link.download = "zone-online-exam-results.csv";
                link.click();
                URL.revokeObjectURL(link.href);
              }}
            >
              Download report
            </button>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full whitespace-nowrap text-left text-sm">
              <thead>
                <tr>
                  <th className="py-2 pr-4">Student</th>
                  <th className="pr-4">City</th>
                  <th className="pr-4">School</th>
                  <th className="pr-4">Class (section)</th>
                  <th className="pr-4">Exam</th>
                  <th className="pr-4">Status</th>
                  <th>Marks</th>
                </tr>
              </thead>
              <tbody>
                {results.map((row) => (
                  <tr key={`${row.exam_id}-${row.school}-${row.student_key}`} className="border-t border-[#e4ebf3]">
                    <td className="py-2 pr-4">{row.student_name}</td>
                    <td className="pr-4">{row.city}</td>
                    <td className="pr-4">{directory.find((item) => item.id === row.school)?.name ?? row.school}</td>
                    <td className="pr-4">
                      {row.class_name} ({row.section_name})
                    </td>
                    <td className="pr-4">{exams.find((exam) => exam.id === row.exam_id)?.title ?? row.exam_id}</td>
                    <td className="pr-4">{row.status}</td>
                    <td>
                      {row.obtained === null ? "—" : Number(row.obtained)}/{Number(row.total)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Panel>
      )}
    </div>
  );
}

function QuestionForm({
  groups,
  busy,
  submit,
}: {
  groups: Group[];
  busy: string;
  submit: (event: FormEvent<HTMLFormElement>, extra?: Record<string, unknown>) => Promise<void>;
}) {
  const [type, setType] = useState("M");
  return (
    <form
      className="grid gap-3 md:grid-cols-2"
      onSubmit={(event) => {
        const form = event.currentTarget;
        const options = [1, 2, 3, 4]
          .map((index) => ({
            title: String(new FormData(form).get(`option${index}`) || "").trim(),
            correct: form.querySelector<HTMLInputElement>(`[name=correct][value="${index}"]`)?.checked ?? false,
          }))
          .filter((option) => option.title);
        void submit(event, {
          action: "question.add",
          group_id: Number(new FormData(form).get("group_id")),
          marks: Number(new FormData(form).get("marks")),
          type,
          options,
        });
      }}
    >
      <label className="text-sm font-semibold">
        Group
        <select className={control} name="group_id" required>
          {groups.map((group) => (
            <option key={group.id} value={group.id}>
              {group.title}
            </option>
          ))}
        </select>
      </label>
      <label className="text-sm font-semibold">
        Type
        <select className={control} value={type} onChange={(event) => setType(event.target.value)}>
          <option value="M">Multiple choice</option>
          <option value="T">True / false</option>
          <option value="F">Short answer</option>
        </select>
      </label>
      <label className="text-sm font-semibold md:col-span-2">
        Question
        <textarea className={control} name="question" required rows={3} />
      </label>
      <label className="text-sm font-semibold">
        Marks
        <input className={control} name="marks" type="number" min={1} max={100} defaultValue={1} required />
      </label>
      {type === "T" && (
        <label className="text-sm font-semibold">
          Answer
          <select className={control} name="true_false">
            <option value="T">True</option>
            <option value="F">False</option>
          </select>
        </label>
      )}
      {type === "F" && (
        <label className="text-sm font-semibold">
          Accepted answer
          <input className={control} name="suitable_words" required />
        </label>
      )}
      {type === "M" &&
        [1, 2, 3, 4].map((index) => (
          <label key={index} className="text-sm font-semibold">
            Option {index}
            <span className="mt-2 flex items-center gap-2">
              <input className={select} name={`option${index}`} required={index < 3} />
              <input type="radio" name="correct" value={index} defaultChecked={index === 1} />
            </span>
          </label>
        ))}
      <button className={button} disabled={busy !== "" || groups.length === 0}>
        Add question
      </button>
    </form>
  );
}
